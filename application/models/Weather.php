<?php

namespace Loom73\Weave\Models;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class Weather
{
    private int $fetchedAt;
    private DateTimeZone $timezone;
    private DateTimeImmutable $reference;

    private array $days = [];
    private array $hours = [];

    public function __construct(
        array $snapshot,
        ?DateTimeImmutable $reference = null
    ) {
        $fetchedAt = $snapshot['fetched_at'] ?? null;
        $forecastDays = $snapshot['data']['forecast']['forecastday'] ?? null;
        $timezone = $snapshot['data']['location']['tz_id'] ?? null;

        if (
            !is_int($fetchedAt)
            || !is_array($forecastDays)
            || !is_string($timezone)
        ):
            throw new InvalidArgumentException(
                'Snapshot meteo non valido.'
            );
        endif;

        $this->fetchedAt = $fetchedAt;
        $this->timezone = new DateTimeZone($timezone);

        $this->reference = (
            $reference ?? new DateTimeImmutable('now')
        )->setTimezone($this->timezone);

        foreach ($forecastDays as $day):
            if (
                !is_array($day)
                || !is_string($day['date'] ?? null)
                || !is_array($day['day'] ?? null)
                || !is_array($day['hour'] ?? null)
            ):
                throw new InvalidArgumentException(
                    'Giorno di previsione non valido.'
                );
            endif;

            $this->days[$day['date']] = $day;

            foreach ($day['hour'] as $hour):
                if (
                    !is_array($hour)
                    || !is_int($hour['time_epoch'] ?? null)
                ):
                    throw new InvalidArgumentException(
                        'Slot orario di previsione non valido.'
                    );
                endif;

                // Il timestamp distingue anche le ore ripetute
                // durante il ritorno all’ora solare.
                $this->hours[$hour['time_epoch']] = $hour;
            endforeach;
        endforeach;

        ksort($this->days);
        ksort($this->hours, SORT_NUMERIC);
    }

    /**
     * Prime N ore successive all’istante di riferimento.
     * La selezione può attraversare la mezzanotte.
     */
    public function nextHours(int $count = 8): array
    {
        if ($count < 1):
            throw new InvalidArgumentException(
                'Il numero di slot deve essere positivo.'
            );
        endif;

        $selected = [];
        $timestamp = $this->reference->getTimestamp();

        foreach ($this->hours as $hour):
            if ($hour['time_epoch'] <= $timestamp):
                continue;
            endif;

            $selected[] = $hour;

            if (count($selected) === $count):
                break;
            endif;
        endforeach;

        return $selected;
    }

    /**
     * Previsioni dei giorni di calendario a partire da oggi.
     * Restituisce i record originali, comprese ore e astronomia.
     */
    public function dailyForecasts(int $count = 3): array
    {
        if ($count < 1):
            throw new InvalidArgumentException(
                'Il numero di giorni deve essere positivo.'
            );
        endif;

        $selected = [];
        $date = $this->reference->setTime(0, 0);

        for ($index = 0; $index < $count; $index++):
            $key = $date->format('Y-m-d');

            if (isset($this->days[$key])):
                $selected[] = $this->days[$key];
            endif;

            $date = $date->modify('+1 day');
        endfor;

        return $selected;
    }

    /**
     * Tutti gli slot disponibili, ordinati cronologicamente.
     */
    public function hourlyForecasts(): array
    {
        return array_values($this->hours);
    }

    /**
     * Slot di una data locale, agli orari richiesti.
     */
    public function daySlots(
        string $date,
        array $hours = [0, 6, 12, 18]
    ): array {
        $parsedDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date,
            $this->timezone
        );

        if (
            !$parsedDate
            || $parsedDate->format('Y-m-d') !== $date
        ):
            throw new InvalidArgumentException(
                'Data di previsione non valida.'
            );
        endif;

        foreach ($hours as $hour):
            if (!is_int($hour) || $hour < 0 || $hour > 23):
                throw new InvalidArgumentException(
                    'Gli orari devono essere interi compresi tra 0 e 23.'
                );
            endif;
        endforeach;

        $selected = [];

        foreach ($this->hours as $hour):
            $localTime = (
            new DateTimeImmutable('@' . $hour['time_epoch'])
            )->setTimezone($this->timezone);

            if ($localTime->format('Y-m-d') !== $date):
                continue;
            endif;

            if (!in_array((int) $localTime->format('G'), $hours, true)):
                continue;
            endif;

            $selected[] = $hour;
        endforeach;

        return $selected;
    }

    /**
     * Alba e tramonto dei giorni disponibili a partire da oggi.
     * Tutti i timestamp sono espressi in secondi Unix.
     */
    public function astronomy(int $count = 3): array
    {
        $selected = [];

        foreach ($this->dailyForecasts($count) as $day):
            $date = $day['date'];
            $astro = $day['astro'] ?? null;

            if (
                !is_array($astro)
                || !is_string($astro['sunrise'] ?? null)
                || !is_string($astro['sunset'] ?? null)
            ):
                throw new InvalidArgumentException(
                    'Dati astronomici non disponibili per ' . $date . '.'
                );
            endif;

            $sunrise = $this->astronomyTimestamp(
                $date,
                $astro['sunrise']
            );

            $sunset = $this->astronomyTimestamp(
                $date,
                $astro['sunset']
            );

            if ($sunrise >= $sunset):
                throw new InvalidArgumentException(
                    'Intervallo alba/tramonto non valido per ' . $date . '.'
                );
            endif;

            $dayStart = (
            new DateTimeImmutable('@' . $sunrise)
            )->setTimezone($this->timezone)->setTime(0, 0);

            $selected[] = [
                'date' => $date,
                'day_start_epoch' => $dayStart->getTimestamp(),
                'day_end_epoch' => $dayStart
                    ->modify('+1 day')
                    ->getTimestamp(),
                'sunrise_epoch' => $sunrise,
                'sunset_epoch' => $sunset,
            ];
        endforeach;

        return $selected;
    }

    /**
     * Converte un orario locale dell’API, ad esempio "07:15 AM",
     * in un timestamp riferito alla data e alla timezone previste.
     */
    private function astronomyTimestamp(string $date, string $time): int
    {
        $time = strtoupper(trim($time));

        if (!preg_match(
            '/\A(?:0?[1-9]|1[0-2]):[0-5][0-9] (?:AM|PM)\z/',
            $time
        )):
            throw new InvalidArgumentException(
                'Orario astronomico non valido per ' . $date . '.'
            );
        endif;

        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d h:i A',
            $date . ' ' . $time,
            $this->timezone
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $parsed === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
        ):
            throw new InvalidArgumentException(
                'Data o orario astronomico non valido per ' . $date . '.'
            );
        endif;

        return $parsed->getTimestamp();
    }

    /** Utility return function */
    public function fetchedAt(): int
    {
        return $this->fetchedAt;
    }
}