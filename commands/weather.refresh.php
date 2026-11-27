<?php

namespace Loom73\Shuttle;

use Throwable;
use Loom73\Weave\Services\WeatherCache;

class WeatherRefresh
{
    public function __construct(array $args = [])
    {
        foreach ($args as $argument):
            if ($argument !== '--force'):
                fwrite(
                    STDERR,
                    'Uso: php shuttle weather.refresh [--force]'
                    . PHP_EOL
                );

                exit(1);
            endif;
        endforeach;

        $force = in_array('--force', $args, true);

        try {
            $cache = new WeatherCache();
            $snapshot = $cache->refresh(force: $force);
        } catch (Throwable $exception) {
            // Gli errori gestiti dai servizi sono già nel Logger.
            // Non stampiamo eccezioni o trace che potrebbero contenere segreti.
            fwrite(
                STDERR,
                'Aggiornamento meteo non riuscito. '
                . 'L’eventuale cache precedente non è stata sostituita. '
                . 'Controlla storage/logs/loom73.log.'
                . PHP_EOL
            );

            exit(1);
        }

        $timezone = new \DateTimeZone('Europe/Rome');

        $fetchedAt = (new \DateTimeImmutable(
            '@' . $snapshot['fetched_at']
        ))->setTimezone($timezone);

        echo 'Cache meteo disponibile.' . PHP_EOL;

        echo 'Acquisizione: '
            . $fetchedAt->format('d/m/Y H:i:s T')
            . PHP_EOL;

        $days = $snapshot['data']['forecast']['forecastday'];

        foreach ($days as $day):
            echo $day['date']
                . ' — '
                . count($day['hour'])
                . ' slot orari'
                . PHP_EOL;
        endforeach;
    }
}