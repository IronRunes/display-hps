<?php

namespace Loom73\Shuttle;

use RuntimeException;
use Loom73\Weave\Services\WeatherApi;

class WeatherTest
{
    public function __construct(array $args = [])
    {
        try {
            $weather = new WeatherApi();
            $data = $weather->fetchForecast();
        } catch (RuntimeException $exception) {
            // Il servizio ha già registrato l’errore nel Logger.
            fwrite(
                STDERR,
                'Acquisizione fallita: '
                . $exception->getMessage()
                . PHP_EOL
            );

            exit(1);
        }

        $location = $data['location'];
        $days = $data['forecast']['forecastday'];

        echo 'Acquisizione WeatherAPI riuscita.' . PHP_EOL;

        echo 'Località: '
            . ($location['name'] ?? 'non disponibile')
            . PHP_EOL;

        echo 'Timezone: '
            . ($location['tz_id'] ?? 'non disponibile')
            . PHP_EOL;

        echo 'Giorni ricevuti: ' . count($days) . PHP_EOL;

        foreach ($days as $day):
            echo $day['date']
                . ' — '
                . count($day['hour'])
                . ' slot orari'
                . PHP_EOL;
        endforeach;
    }
}