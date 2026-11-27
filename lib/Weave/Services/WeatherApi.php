<?php

namespace Loom73\Weave\Services;

use CurlHandle;
use JsonException;
use RuntimeException;
use Loom73\Woodframe\Config;
use Loom73\Woodframe\Logger;
class WeatherApi
{

    private const string ENDPOINT = 'https://api.weatherapi.com/v1/forecast.json';

    private const int MAX_RESPONSE_BYTES = 2 * 1024 * 1024;

    public function requestForecast(): array
    {
        if (!extension_loaded('curl')) :
            throw new RuntimeException(
                'L’estensione PHP cURL non è disponibile.'
            );
        endif;

        $key = $_SERVER['WEATHER_API_KEY']
            ?? $_ENV['WEATHER_API_KEY']
            ?? '';

        if (!is_string($key) || trim($key) === '') :
            throw new RuntimeException(
                'WEATHER_API_KEY non configurata.'
            );
        endif;

        $location = Config::get('weather.location', 'Rome,Italy');
        $language = Config::get('weather.language', 'it');
        $days = Config::get('weather.days', 3);

        if (
            !is_string($location)
            || trim($location) === ''
            || !is_string($language)
            || trim($language) === ''
            || !is_int($days)
            || $days < 1
            || $days > 3
        ) :
            throw new RuntimeException(
                'Configurazione meteo non valida.'
            );
        endif;

        $query = http_build_query(
            [
                'key' => trim($key),
                'q' => $location,
                'days' => $days,
                'lang' => $language,
                'aqi' => 'no',
                'alerts' => 'no',
            ],
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        $handle = curl_init();

        if ($handle === false) :
            throw new RuntimeException(
                'Impossibile inizializzare la richiesta meteo.'
            );
        endif;

        $body = '';
        $responseTooLarge = false;

        try {
            $configured = curl_setopt_array($handle, [
                CURLOPT_URL => self::ENDPOINT . '?' . $query,
                CURLOPT_HTTPGET => true,
                CURLOPT_PROTOCOLS_STR => 'HTTPS',
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                ],
                CURLOPT_USERAGENT => 'Level73-HPS-Weather/1.0',

                // Raccoglie il body senza stamparlo e limita la memoria.
                CURLOPT_WRITEFUNCTION => static function (
                    CurlHandle $handle,
                    string $chunk
                ) use (&$body, &$responseTooLarge): int {
                    $length = strlen($chunk);

                    if (strlen($body) + $length > self::MAX_RESPONSE_BYTES) :
                        $responseTooLarge = true;
                        return 0;
                    endif;

                    $body .= $chunk;

                    return $length;
                },
            ]);

            if (!$configured) :
                throw new RuntimeException(
                    'Impossibile configurare la richiesta meteo.'
                );
            endif;

            $executed = curl_exec($handle);

            if ($responseTooLarge) :
                throw new RuntimeException(
                    'La risposta meteo supera la dimensione consentita.'
                );
            endif;

            if ($executed === false) :
                // Non includiamo URL o messaggi remoti nell’eccezione.
                throw new RuntimeException(
                    'Richiesta meteo fallita: errore cURL '
                    . curl_errno($handle) . '.'
                );
            endif;

            $status = (int) curl_getinfo(
                $handle,
                CURLINFO_HTTP_CODE
            );

            if ($status !== 200) :
                throw new RuntimeException(
                    'WeatherAPI ha restituito HTTP ' . $status . '.'
                );
            endif;
        } finally {
            // PHP libera la connessione quando rilascia il CurlHandle.
            unset($handle);
        }

        try {
            $data = json_decode(
                $body,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            throw new RuntimeException(
                'WeatherAPI ha restituito un JSON non valido.'
            );
        }

        if (!is_array($data) || isset($data['error'])) :
            throw new RuntimeException(
                'WeatherAPI ha restituito una risposta di errore.'
            );
        endif;

        $forecastDays = $data['forecast']['forecastday'] ?? null;

        if (
            !is_array($data['location'] ?? null)
            || !is_array($forecastDays)
            || count($forecastDays) !== $days
        ):
            throw new RuntimeException(
                'La risposta meteo non copre i giorni richiesti.'
            );
        endif;

        foreach ($forecastDays as $day) :
            if (
                !is_array($day)
                || !is_string($day['date'] ?? null)
                || !is_array($day['day'] ?? null)
                || !is_array($day['hour'] ?? null)
                || $day['hour'] === []
            ):
                throw new RuntimeException(
                    'La risposta meteo contiene un giorno incompleto.'
                );
            endif;
        endforeach;

        return $data;
    }

    public function fetchForecast(): array
    {
        try {
            return $this->requestForecast();
        } catch (RuntimeException $exception) {
            Logger::error(
                source: 'WeatherAPI',
                message: $exception->getMessage(),
                context: [
                    'operation' => 'forecast',
                ]
            );

            throw $exception;
        }
    }

}