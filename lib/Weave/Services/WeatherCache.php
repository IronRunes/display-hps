<?php

namespace Loom73\Weave\Services;

use JsonException;
use RuntimeException;
use Throwable;
use Loom73\Woodframe\Config;
use Loom73\Woodframe\Logger;

class WeatherCache
{
    private string $directory;
    private string $file;
    private int $ttl;

    public function __construct()
    {
        $this->directory = Config::get(
            'weather.cache_directory',
            ROOT_DIR . '/storage/cache/weather'
        );

        $this->file = $this->directory . '/forecast.json';

        $this->ttl = (int) Config::get(
            'weather.cache_ttl',
            4 * 60 * 60
        );

        if ($this->ttl < 1):
            throw new RuntimeException('Durata della cache meteo non valida.');
        endif;
    }

    /**
     * Legge l’ultimo snapshot disponibile, anche se scaduto.
     * Non effettua chiamate al provider.
     */
    public function read(): ?array
    {
        if (!is_file($this->file)):
            return null;
        endif;

        $json = @file_get_contents($this->file);

        if ($json === false):
            return null;
        endif;

        try {
            $snapshot = json_decode(
                $json,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            return null;
        }

        if (
            !is_array($snapshot)
            || ($snapshot['schema_version'] ?? null) !== 1
            || !is_int($snapshot['fetched_at'] ?? null)
            || !is_array($snapshot['data'] ?? null)
        ):
            return null;
        endif;

        return $snapshot;
    }

    public function isFresh(array $snapshot): bool
    {
        $fetchedAt = $snapshot['fetched_at'] ?? null;

        if (!is_int($fetchedAt)):
            return false;
        endif;

        $age = time() - $fetchedAt;

        return $age >= 0 && $age < $this->ttl;
    }

    /**
     * Aggiorna solo se necessario, salvo richiesta esplicita.
     * Il chiamante gestisce le eccezioni; la cache precedente resta intatta.
     */
    public function refresh(bool $force = false): array
    {
        if (
            !is_dir($this->directory)
            && !@mkdir($this->directory, 0770, true)
            && !is_dir($this->directory)
        ):
            $this->fail('Impossibile creare la directory della cache meteo.');
        endif;

        $lock = @fopen($this->directory . '/refresh.lock', 'c');

        if ($lock === false):
            $this->fail('Impossibile aprire il lock della cache meteo.');
        endif;

        $locked = false;

        try {
            $locked = flock($lock, LOCK_EX);

            if (!$locked):
                $this->fail('Impossibile acquisire il lock della cache meteo.');
            endif;

            // Rilettura dopo il lock: un altro processo potrebbe
            // avere già completato l’aggiornamento.
            $snapshot = $this->read();

            if (
                !$force
                && $snapshot !== null
                && $this->isFresh($snapshot)
            ):
                return $snapshot;
            endif;

            // WeatherApi registra già gli eventuali errori di acquisizione.
            $data = (new WeatherApi())->fetchForecast();

            $snapshot = [
                'schema_version' => 1,
                'fetched_at' => time(),
                'data' => $data,
            ];

            $this->write($snapshot);

            return $snapshot;
        } finally {
            if ($locked):
                flock($lock, LOCK_UN);
            endif;

            fclose($lock);
        }
    }

    private function write(array $snapshot): void
    {
        $temporary = null;

        try {
            $json = json_encode(
                $snapshot,
                JSON_THROW_ON_ERROR
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
            );

            $temporary = @tempnam($this->directory, 'forecast-');

            if ($temporary === false):
                throw new RuntimeException(
                    'Impossibile creare il file temporaneo della cache meteo.'
                );
            endif;

            // tempnam può ripiegare sulla directory temporanea di sistema.
            if (realpath(dirname($temporary)) !== realpath($this->directory)):
                throw new RuntimeException(
                    'Il file temporaneo non è nella directory della cache meteo.'
                );
            endif;

            $written = @file_put_contents($temporary, $json);

            if ($written === false || $written !== strlen($json)):
                throw new RuntimeException(
                    'Scrittura della cache meteo incompleta.'
                );
            endif;

            // Consente la lettura anche al gruppo dell’applicazione.
            if (!@chmod($temporary, 0640)):
                throw new RuntimeException(
                    'Impossibile impostare i permessi della cache meteo.'
                );
            endif;

            if (!@rename($temporary, $this->file)):
                throw new RuntimeException(
                    'Impossibile sostituire la cache meteo.'
                );
            endif;

            $temporary = null;
        } catch (Throwable $exception) {
            Logger::error(
                source: 'WeatherCache',
                message: 'Aggiornamento del file di cache non riuscito.',
                context: [
                    'operation' => 'write',
                    'exception_type' => get_class($exception),
                    'detail' => $exception->getMessage(),
                ]
            );

            throw $exception;
        } finally {
            if (is_string($temporary) && is_file($temporary)):
                @unlink($temporary);
            endif;
        }
    }

    private function fail(string $message): never
    {
        Logger::error(
            source: 'WeatherCache',
            message: $message
        );

        throw new RuntimeException($message);
    }
}