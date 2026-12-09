<?php

namespace Loom73\Weave\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use Loom73\Weave\Services\DisplaySnapshot;
use RuntimeException;
use Throwable;

use Loom73\Weave\Models\Notice;
use Loom73\Weave\Models\Weather;

use Loom73\Weave\Services\WeatherCache;

use Loom73\Woodframe\Ctrl;
use Loom73\Woodframe\Logger;

class DisplayCtrl extends Ctrl
{

    private Notice $Notice;

    public function __construct($model, $controller, $method)
    {
        parent::__construct($model, $controller, $method);

        /** Set up internal Models */
        $this->Notice = new Notice();
    }

    public function index(): void
    {
        $this->requireEditor();

        $baseUrl = rtrim((string) $_SERVER['APPURL'], '/');

        $this->set('title', 'Contenuti per il display');
        $this->set('meta_description', '');

        $this->set('endpoints', [
            [
                'label' => 'Sala Vivaldi',
                'description' => 'Evento della sala Vivaldi.',
                'url' => $baseUrl . '/display/room/vivaldi',
                'edit' => 'rooms/edit/1',
            ],
            [
                'label' => 'Sala Alfa',
                'description' => 'Evento della sala Alfa.',
                'url' => $baseUrl . '/display/room/alfa',
                'edit' => 'rooms/edit/2',
            ],
            [
                'label' => 'Sala Omega',
                'description' => 'Evento della sala Omega.',
                'url' => $baseUrl . '/display/room/omega',
                'edit' => 'rooms/edit/3',
            ],
            [
                'label' => 'Sale riunioni — vista aggregata',
                'description' => 'Sale visibili nell’ordine configurato nel CMS.',
                'url' => $baseUrl . '/display/rooms',
                'edit' => 'rooms',
            ],
            [
                'label' => 'Avviso generale',
                'description' => 'Titolo e testo dell’avviso configurato nel CMS.',
                'url' => $baseUrl . '/display/notice',
                'edit' => 'notice/edit',
            ],
            [
                'label' => 'Gallery',
                'description' => 'Slideshow delle immagini pubblicate.',
                'url' => $baseUrl . '/display/gallery',
                'edit' => 'gallery',
            ],
            [
                'label' => 'Meteo Roma',
                'description' => 'Condizioni attuali e previsioni per Roma.',
                'url' => $baseUrl . '/display/weather',
                'edit' => null,
            ],
            [
                'label' => 'Orologi internazionali',
                'description' => 'Orologi visibili con fusi orari e quadranti configurati.',
                'url' => $baseUrl . '/display/clocks',
                'edit' => 'clocks',
            ],
        ]);

    }

    public function notice(): void
    {
        $snapshots = new DisplaySnapshot($this->Notice);
        $snapshot = $snapshots->notice();

        $this->set('title', 'Avviso generale');
        $this->set('meta_description', '');
        $this->set('bodyClass', 'display display-notice');
        $this->set('snapshot', $snapshot);
    }

    public function gallery(): void
    {
        $snapshots = new DisplaySnapshot();
        $snapshot = $snapshots->gallery();

        $this->set('title', 'Gallery');
        $this->set('meta_description', '');
        $this->set('bodyClass', 'display display-gallery');
        $this->set('snapshot', $snapshot);
    }


    public function weather(): void
    {
        $this->set('title', 'Meteo Roma');
        $this->set('meta_description', '');
        $this->set('bodyClass', 'display display-weather');
        $this->set('weather_available', false);

        try {
            $snapshot = (new DisplaySnapshot())->weather();

            $this->set('snapshot', $snapshot);
            $this->set('weather_available', true);
        } catch (Throwable $exception) {
            // DisplaySnapshot registra già il dettaglio dell’errore.
            http_response_code(503);
        }
    }

    public function clocks(): void
    {
        $this->set('title', 'Orologi internazionali');
        $this->set('meta_description', '');
        $this->set('bodyClass', 'display display-clocks');
        $this->set('clocks_available', false);

        try {
            $snapshot = (new DisplaySnapshot())->clocks();

            $this->set('snapshot', $snapshot);
            $this->set('clocks_available', true);
        } catch (Throwable $exception) {
            // DisplaySnapshot registra già il dettaglio dell’errore.
            http_response_code(503);
        }
    }

    public function room(string $slug = ''): void
    {
        $this->set('title', 'Sala riunioni');
        $this->set('meta_description', '');
        $this->set('bodyClass', 'display display-room');
        $this->set('room_available', false);

        try {
            $snapshot = (new DisplaySnapshot())->room($slug);

            if ($snapshot === null):
                http_response_code(404);
                return;
            endif;

            $this->set('title', $snapshot['data']['room']['name']);
            $this->set('snapshot', $snapshot);
            $this->set('room_available', true);
        } catch (Throwable $exception) {
            // Il servizio registra già l’errore.
            http_response_code(503);
        }
    }

    public function rooms(): void
    {
        $this->set('title', 'Sale riunioni');
        $this->set('meta_description', '');
        $this->set('bodyClass', 'display display-rooms');
        $this->set('rooms_available', false);

        try {
            $snapshot = (new DisplaySnapshot())->rooms();

            $this->set('snapshot', $snapshot);
            $this->set('rooms_available', true);
        } catch (Throwable $exception) {
            http_response_code(503);
        }
    }


    public function debug(): void
    {
        $this->set('title', 'Debug');
        $this->set('meta_description', '');
        $this->set('bodyClass', 'display display-debug');
    }

    /** Watcher Endpoints */
    public function noticeData(): never
    {
        $this->disableRender();

        try {
            $snapshots = new DisplaySnapshot($this->Notice);

            $json = json_encode(
                $snapshots->notice(),
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );

            http_response_code(200);
        } catch (Throwable $exception) {
            // Gli errori di preparazione sono già registrati dal servizio.
            // La serializzazione avviene invece qui nel controller.
            if ($exception instanceof \JsonException):
                Logger::error(
                    source: 'DisplayCtrl',
                    message: 'Serializzazione dello snapshot non riuscita.',
                    context: [
                        'component' => 'notice',
                        'detail' => $exception->getMessage(),
                    ]
                );
            endif;

            http_response_code(503);

            $json = '{"error":"Contenuto temporaneamente non disponibile."}';
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        echo $json;
        exit;
    }

    public function galleryData(): never
    {
        $this->disableRender();

        try {
            $snapshots = new DisplaySnapshot();

            $json = json_encode(
                $snapshots->gallery(),
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );

            http_response_code(200);
        } catch (Throwable $exception) {
            if ($exception instanceof \JsonException):
                Logger::error(
                    source: 'DisplayCtrl',
                    message: 'Serializzazione dello snapshot non riuscita.',
                    context: [
                        'component' => 'gallery',
                        'detail' => $exception->getMessage(),
                    ]
                );
            endif;

            http_response_code(503);

            $json = '{"error":"Contenuto temporaneamente non disponibile."}';
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        echo $json;
        exit;
    }

    public function weatherData(): never
    {
        $this->disableRender();

        try {
            $snapshots = new DisplaySnapshot();

            $json = json_encode(
                $snapshots->weather(),
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );

            http_response_code(200);
        } catch (Throwable $exception) {
            if ($exception instanceof \JsonException):
                Logger::error(
                    source: 'DisplayCtrl',
                    message: 'Serializzazione dello snapshot non riuscita.',
                    context: [
                        'component' => 'weather',
                        'detail' => $exception->getMessage(),
                    ]
                );
            endif;

            http_response_code(503);

            $json = '{"error":"Dati meteo temporaneamente non disponibili."}';
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        echo $json;
        exit;
    }

    public function clocksData(): never
    {
        $this->disableRender();

        try {
            $snapshot = (new DisplaySnapshot())->clocks();

            $json = json_encode(
                $snapshot,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );

            $status = 200;
        } catch (Throwable $exception) {
            if ($exception instanceof \JsonException):
                Logger::error(
                    source: 'DisplayCtrl',
                    message: 'Serializzazione dello snapshot degli orologi non riuscita.',
                    context: [
                        'exception_type' => get_class($exception),
                        'detail' => $exception->getMessage(),
                    ]
                );
            endif;

            $status = 503;
            $json = '{"error":"Orologi temporaneamente indisponibili."}';
        }

        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        echo $json;
        exit;
    }
    public function roomData(string $slug = ''): never
    {
        $this->sendRoomsJson(
            fn (): ?array => (new DisplaySnapshot())->room($slug)
        );
    }

    public function roomsData(): never
    {
        $this->sendRoomsJson(
            fn (): array => (new DisplaySnapshot())->rooms()
        );
    }

    private function sendRoomsJson(callable $loadSnapshot): never
    {
        $this->disableRender();

        try {
            $snapshot = $loadSnapshot();

            if ($snapshot === null):
                $status = 404;
                $payload = ['error' => 'Sala non trovata.'];
            else:
                $status = 200;
                $payload = $snapshot;
            endif;

            $json = json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
        } catch (Throwable $exception) {
            // Gli errori del servizio sono già registrati.
            // Registriamo qui quelli della serializzazione finale.
            if ($exception instanceof \JsonException):
                Logger::error(
                    source: 'DisplayCtrl',
                    message: 'Serializzazione dello snapshot delle sale non riuscita.',
                    context: [
                        'exception_type' => get_class($exception),
                        'detail' => $exception->getMessage(),
                    ]
                );
            endif;

            $status = 503;
            $json = '{"error":"Informazioni sulle sale temporaneamente indisponibili."}';
        }

        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        echo $json;
        exit;
    }



}