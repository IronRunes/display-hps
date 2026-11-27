<?php

namespace Loom73\Weave\Services;

use Loom73\Brocade\Formatting;
use Loom73\Weave\Models\Clocks;
use Loom73\Weave\Models\Gallery;
use Loom73\Weave\Models\Notice;
use Loom73\Weave\Models\Weather;
use Loom73\Weave\Models\Rooms;
use Loom73\Woodframe\Logger;
use RuntimeException;
use Throwable;

class DisplaySnapshot
{
    private Notice $Notice;

    public function __construct(?Notice $notice = null)
    {
        $this->Notice = $notice ?? new Notice();
    }
    public function notice(): array
    {
        try {
            $result = $this->Notice->getById(1);
            if($result->fails()):
                throw new RuntimeException(
                    'Lettura avviso generale non riuscita',
                    previous: $result->exception()
                );
            endif;
            $notice = $result->first();

            if(!$notice):
                throw new RuntimeException(
                    'Avviso generale con ID: 1 non trovato',
                );
            endif;

            $revision = $notice->modified_at ?? $notice->created_at ?? null;
            if(!is_string($revision) || trim($revision) === ''):
                throw new RuntimeException(
                    'Revisione avviso generale non disponibile',
                );
            endif;

            return [
                'revision' => $revision,
                'data' => [
                    'title_html' => Formatting::renderBasic( (string) $notice->title),
                    'content_html' => Formatting::renderBasic( (string) $notice->content),
                ],
            ];
        }
        catch (Throwable $exception){
            Logger::error(
                source:'DisplaySnapshot',
                message: 'Preparazione dello snapshot Avviso generale non riuscita',
                context: [
                    'component'         => 'notice',
                    'exception_type'    => get_class($exception),
                    'detail'            => $exception->getMessage(),
                    'previous_detail'   => $exception->getPrevious()?->getMessage(),
                ]
            );
            throw $exception;
        }

    }


    public function gallery(): array
    {
        try {
            $gallery = new Gallery();

            $settingsResult = $gallery->settings();

            if ($settingsResult->fails()):
                throw new RuntimeException(
                    'Lettura delle impostazioni della gallery non riuscita.',
                    previous: $settingsResult->exception()
                );
            endif;

            $settings = $settingsResult->first();

            if (!$settings):
                throw new RuntimeException(
                    'Impostazioni della gallery non trovate.'
                );
            endif;

            $duration = (int) $settings->slide_duration_seconds;

            if (
                $duration < Gallery::SLIDE_DURATION_MIN
                || $duration > Gallery::SLIDE_DURATION_MAX
            ):
                throw new RuntimeException(
                    'Durata delle slide della gallery non valida.'
                );
            endif;

            $layout = (string) $settings->layout;

            if (!Gallery::isValidLayout($layout)):
                throw new RuntimeException(
                    'Formato della gallery non valido.'
                );
            endif;

            $imagesResult = $gallery->displayImages();

            if ($imagesResult->fails()):
                throw new RuntimeException(
                    'Lettura delle slide pubblicate non riuscita.',
                    previous: $imagesResult->exception()
                );
            endif;

            $slides = [];

            foreach ($imagesResult->all() as $image):
                $slides[] = [
                    'id' => (string) $image->idgallery_image,
                    'url' => '/asset/view/'
                        . rawurlencode((string) $image->display_uuid),
                ];
            endforeach;

            $data = [
                'slide_duration_seconds' => $duration,
                'layout' => $layout,
                'slides' => $slides,
            ];

            $revision = hash(
                'sha256',
                json_encode(
                    $data,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                )
            );

            return [
                'revision' => $revision,
                'data' => $data,
            ];
        } catch (Throwable $exception) {
            Logger::error(
                source: 'DisplaySnapshot',
                message: 'Preparazione dello snapshot della gallery non riuscita.',
                context: [
                    'component' => 'gallery',
                    'exception_type' => get_class($exception),
                    'detail' => $exception->getMessage(),
                    'previous_detail' => $exception
                        ->getPrevious()
                        ?->getMessage(),
                ]
            );

            throw $exception;
        }
    }

    public function weather(): array
    {
        try {
            $cache = new WeatherCache();
            $snapshot = $cache->read();

            if ($snapshot === null):
                throw new RuntimeException(
                    'Cache meteo non disponibile.'
                );
            endif;

            $weather = new Weather($snapshot);

            $hours = [];

            foreach ($weather->hourlyForecasts() as $hour):
                $hours[] = [
                    'time_epoch' => $hour['time_epoch'],
                    'temp_c' => $hour['temp_c'],
                    'is_day' => $hour['is_day'],
                    'chance_of_rain' => $hour['chance_of_rain'],
                    'condition' => [
                        'code' => $hour['condition']['code'],
                        'text' => $hour['condition']['text'],
                        'icon' => $hour['condition']['icon'],
                    ],
                ];
            endforeach;

            $days = [];

            foreach ($weather->dailyForecasts() as $day):
                $days[] = [
                    'date' => $day['date'],
                    'mintemp_c' => $day['day']['mintemp_c'],
                    'maxtemp_c' => $day['day']['maxtemp_c'],
                    'avgtemp_c' => $day['day']['avgtemp_c'],
                    'condition' => [
                        'code' => $day['day']['condition']['code'],
                        'text' => $day['day']['condition']['text'],
                        'icon' => $day['day']['condition']['icon'],
                    ],
                ];
            endforeach;

            $current = $snapshot['data']['current'];

            $data = [
                'timezone' => $snapshot['data']['location']['tz_id'],
                'fetched_at' => $weather->fetchedAt(),
                'stale' => !$cache->isFresh($snapshot),
                'astronomy' => $weather->astronomy(),
                'current' => [
                    'last_updated_epoch' => $current['last_updated_epoch'],
                    'temp_c' => $current['temp_c'],
                    'is_day' => $current['is_day'],
                    'condition' => [
                        'code' => $current['condition']['code'],
                        'text' => $current['condition']['text'],
                        'icon' => $current['condition']['icon'],
                    ],
                ],
                'hours' => $hours,
                'days' => $days,
            ];

            return [
                'revision' => hash(
                    'sha256',
                    json_encode(
                        $data,
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    )
                ),
                'data' => $data,
            ];
        } catch (Throwable $exception) {
            Logger::error(
                source: 'DisplaySnapshot',
                message: 'Preparazione dello snapshot meteo non riuscita.',
                context: [
                    'component' => 'weather',
                    'exception_type' => get_class($exception),
                    'detail' => $exception->getMessage(),
                    'previous_detail' => $exception
                        ->getPrevious()
                        ?->getMessage(),
                ]
            );

            throw $exception;
        }
    }

    public function clocks(): array
    {
        try {
            $result = (new Clocks())->displayClocks();

            if ($result->fails()):
                throw new RuntimeException(
                    'Lettura degli orologi pubblicati non riuscita.',
                    previous: $result->exception()
                );
            endif;

            $clocks = [];

            foreach ($result->all() as $clock):
                $timezone = (string) $clock->timezone;
                $skin = (string) $clock->skin;

                if (!Clocks::isValidTimezone($timezone)):
                    throw new RuntimeException(
                        'Fuso orario non valido per l’orologio '
                        . $clock->idclock . '.'
                    );
                endif;

                if (!Clocks::isValidSkin($skin)):
                    throw new RuntimeException(
                        'Skin non valida per l’orologio '
                        . $clock->idclock . '.'
                    );
                endif;

                $clocks[] = [
                    'id' => (string) $clock->idclock,
                    'label' => (string) $clock->label,
                    'timezone' => $timezone,
                    'skin' => $skin,
                ];
            endforeach;

            if (count($clocks) > 6):
                throw new RuntimeException(
                    'Il display supporta al massimo sei orologi.'
                );
            endif;

            $data = [
                'clocks' => $clocks,
            ];

            return [
                'revision' => hash(
                    'sha256',
                    json_encode(
                        $data,
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    )
                ),
                'data' => $data,
            ];
        } catch (Throwable $exception) {
            Logger::error(
                source: 'DisplaySnapshot',
                message: 'Preparazione dello snapshot degli orologi non riuscita.',
                context: [
                    'component' => 'clocks',
                    'exception_type' => get_class($exception),
                    'detail' => $exception->getMessage(),
                    'previous_detail' => $exception
                        ->getPrevious()
                        ?->getMessage(),
                ]
            );

            throw $exception;
        }
    }
    public function room(string $slug): ?array
    {
        try {
            $result = (new Rooms())->getBySlug($slug);

            if ($result->fails()):
                throw new RuntimeException(
                    'Lettura della sala non riuscita.',
                    previous: $result->exception()
                );
            endif;

            $room = $result->first();

            if ($room === null):
                return null;
            endif;

            return $this->roomSnapshot([
                'room' => $this->roomData($room),
            ]);
        } catch (Throwable $exception) {
            $this->logRoomsError($exception, 'room', $slug);
            throw $exception;
        }
    }

    public function rooms(): array
    {
        try {
            $result = (new Rooms())->displayRooms();

            if ($result->fails()):
                throw new RuntimeException(
                    'Lettura delle sale pubblicate non riuscita.',
                    previous: $result->exception()
                );
            endif;

            $rooms = [];

            foreach ($result->all() as $room):
                $rooms[] = $this->roomData($room);
            endforeach;

            return $this->roomSnapshot([
                'rooms' => $rooms,
            ]);
        } catch (Throwable $exception) {
            $this->logRoomsError($exception, 'rooms');
            throw $exception;
        }
    }

    private function roomData(object $room): array
    {
        return [
            'id' => (string) $room->idroom,
            'name' => (string) $room->name,
            'slug' => (string) $room->slug,
            'event_title_html' => Formatting::renderBasic(
                (string) ($room->event_title ?? '')
            ),
            'event_description_html' => Formatting::renderBasic(
                (string) ($room->event_description ?? '')
            ),
            'event_date' => $room->event_date,
            'event_start_time' => $room->event_start_time,
            'event_end_time' => $room->event_end_time,
        ];
    }

    private function roomSnapshot(array $data): array
    {
        return [
            'revision' => hash(
                'sha256',
                json_encode(
                    $data,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                )
            ),
            'data' => $data,
        ];
    }

    private function logRoomsError(
        Throwable $exception,
        string $component,
        ?string $slug = null
    ): void {
        Logger::error(
            source: 'DisplaySnapshot',
            message: 'Preparazione dello snapshot delle sale non riuscita.',
            context: [
                'component' => $component,
                'slug' => $slug,
                'exception_type' => get_class($exception),
                'detail' => $exception->getMessage(),
                'previous_detail' => $exception
                    ->getPrevious()
                    ?->getMessage(),
            ]
        );
    }
}