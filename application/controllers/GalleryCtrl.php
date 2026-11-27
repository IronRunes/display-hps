<?php

namespace Loom73\Weave\Controllers;

use RuntimeException;
use Loom73\Weave\Models\Gallery;
use Loom73\Weave\Services\GalleryUploader;
use Loom73\Weave\Services\GalleryRemover;
use Loom73\Weave\Models\GalleryImage;
use Loom73\Woodframe\Ctrl;

class GalleryCtrl extends Ctrl
{
    private Gallery $Gallery;

    public function __construct($model, $controller, $method)
    {
        parent::__construct($model, $controller, $method);

        $this->requireEditor();

        if (!$this->_model instanceof Gallery):
            throw new RuntimeException(
                'Modello Gallery non disponibile.'
            );
        endif;

        $this->Gallery = $this->_model;
    }

    public function index(): void
    {
        $images = $this->Gallery->images();

        if ($images->fails()):
            throw new RuntimeException(
                'Impossibile caricare la gallery.',
                0,
                $images->exception()
            );
        endif;

        $this->set('title', 'Gallery');
        $this->set('images', $images->all());
        $settings = $this->Gallery->settings();

        if ($settings->fails() || !$settings->first()):
            throw new RuntimeException(
                'Impossibile caricare le impostazioni della gallery.',
                previous: $settings->exception()
            );
        endif;

        $this->set('gallerySettings', $settings->first());
        $this->set('layouts', Gallery::LAYOUTS);
    }

    public function upload(): void
    {
        if (
            !is_string($_POST['csrf'] ?? null)
            || !$this->isPost(notEmpty: true)
        ):
            $this->redirectWithError('/gallery', [
                'message' => 'Richiesta non valida. Riapri il modulo.',
            ]);
        endif;

        $file = $_FILES['image'] ?? null;

        if (!is_array($file)):
            $this->redirectWithError('/gallery', [
                'message' => 'Seleziona un’immagine da caricare.',
            ]);
        endif;

        $userId = (int) ($this->user?->first()?->id ?? 0);

        if ($userId < 1):
            $this->redirectWithError('/gallery', [
                'message' => 'Impossibile identificare l’utente.',
            ]);
        endif;

        $uploader = new GalleryUploader();

        $result = $uploader->upload(
            file: $file,
            uploadedBy: $userId
        );

        if ($result->fails()):
            // Il servizio registra i dettagli tecnici nel Logger.
            $this->redirectWithError('/gallery', [
                'message' => 'Caricamento non riuscito. '
                    . 'Verifica che il file sia un PNG/JPEG '
                    . 'e rispetti i limiti previsti.',
            ]);
        endif;

        $created = $result->first();

        $recorded = $this->recordAction(
            action: 'gallery.image.upload',
            ownerType: 'gallery',
            ownerId: (string) Gallery::ID,
            summary: 'Immagine aggiunta alla gallery',
            metadata: [
                'gallery_image_id' => $result->insertId,
                'original_asset_id' => $created->original_asset_id,
                'display_asset_id' => $created->display_asset_id,
                'width' => $created->width,
                'height' => $created->height,
            ],
            actorId: $userId
        );

        $this->destroyToken();

        if (!$recorded):
            $this->redirectWithWarning('/gallery', [
                'message' => 'Immagine aggiunta, ma registrazione '
                    . 'nel registro attività non riuscita.',
            ]);
        endif;

        $this->redirectWithSuccess('/gallery', [
            'message' => 'Immagine aggiunta alla gallery.',
        ]);
    }

    /** Cambia la visibilità di una slide */
    public function visibility($id): never
    {
        if (
            !is_string($_POST['csrf'] ?? null)
            || !$this->isPost(notEmpty: true)
        ):
            $this->visibilityResponse(
                false,
                'Richiesta non valida. Ricarica la pagina e riprova.',
                403
            );
        endif;

        $id = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id === false):
            $this->visibilityResponse(false, 'Slide non valida.', 400);
        endif;

        $value = $this->posted('is_visible', false);

        if (!in_array($value, ['0', '1'], true)):
            $this->visibilityResponse(
                false,
                'Stato di visualizzazione non valido.',
                422
            );
        endif;

        $images = new GalleryImage();
        $result = $images->getById($id);

        if ($result->fails()):
            $this->visibilityResponse(
                false,
                'Impossibile recuperare la slide.',
                500
            );
        endif;

        $slide = $result->first();

        if (!$slide || (int) $slide->idgallery !== Gallery::ID):
            $this->visibilityResponse(false, 'Slide non trovata.', 404);
        endif;

        $isVisible = $value === '1';
        $wasVisible = (int) $slide->is_visible === 1;

        if ($isVisible === $wasVisible):
            $this->visibilityResponse(
                true,
                'La slide ha già lo stato richiesto.',
                isVisible: $isVisible
            );
        endif;

        $saved = $images->setVisibility($id, $isVisible);

        if ($saved->fails()):
            $this->visibilityResponse(
                false,
                'Impossibile aggiornare la visibilità della slide.',
                500
            );
        endif;

        $recorded = $this->recordAction(
            action: 'gallery.image.visibility',
            ownerType: 'gallery',
            ownerId: (string) Gallery::ID,
            summary: $isVisible
                ? 'Slide inclusa nello slideshow.'
                : 'Slide esclusa dallo slideshow.',
            metadata: [
                'gallery_image_id' => $id,
                'previous_is_visible' => $wasVisible,
                'is_visible' => $isVisible,
            ]
        );

        $message = $isVisible
            ? 'Slide visibile nello slideshow.'
            : 'Slide nascosta dallo slideshow.';

        if (!$recorded):
            $message .= ' Registrazione nel registro attività non riuscita.';
        endif;

        $this->visibilityResponse(
            true,
            $message,
            isVisible: $isVisible
        );
    }


    /** Sposta le slide secondo ordine */
    public function move($id): void
    {
        if(
            !is_string($_POST['csrf'] ?? null)
            || !$this->isPost(notEmpty: true)
        ):
            $this->redirectWithError('/gallery', [
                'message' => 'Richiesta non valida.',
            ]);
        endif;

        $id = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id === false):
            $this->redirectWithError('/gallery', [
                'message' => 'Slide non valida.',
            ]);
        endif;

        $direction = $this->posted('direction', false);

        if (!in_array($direction, ['up', 'down'], true)):
            $this->redirectWithError('/gallery', [
                'message' => 'Direzione non valida.',
            ]);
        endif;

        $images = new GalleryImage();
        $result = $images->move($id, $direction);

        if ($result->fails()):
            $this->redirectWithError('/gallery', [
                'message' => 'Impossibile modificare l’ordine delle slide.',
            ]);
        endif;

        $change = $result->first();

        if (!$change):
            $this->redirectWithInfo('/gallery', [
                'message' => 'La slide è già nella posizione limite.',
            ]);
        endif;

        $recorded = $this->recordAction(
            action: 'gallery.image.move',
            ownerType: 'gallery',
            ownerId: (string) Gallery::ID,
            summary: 'Ordine delle slide modificato.',
            metadata: [
                'gallery_image_id' => $change->gallery_image_id,
                'swapped_with_id' => $change->swapped_with_id,
                'direction' => $change->direction,
                'previous_position' => $change->previous_position,
                'position' => $change->position,
            ]
        );

        if (!$recorded):
            $this->redirectWithWarning('/gallery', [
                'message' => 'Ordine aggiornato, ma registrazione nel registro attività non riuscita.',
            ]);
        endif;

        $this->redirectWithSuccess('/gallery', [
            'message' => 'Ordine delle slide aggiornato.',
        ]);
    }

    public function remove($id): void
    {
        if (
            !is_string($_POST['csrf'] ?? null)
            || !$this->isPost(notEmpty: true)
        ):
            $this->redirectWithError('/gallery', [
                'message' => 'Richiesta non valida.',
            ]);
        endif;

        $id = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($id === false):
            $this->redirectWithError('/gallery', [
                'message' => 'Slide non valida.',
            ]);
        endif;

        $remover = new GalleryRemover();
        $result = $remover->remove($id);

        if ($result->fails()):
            $this->redirectWithError('/gallery', [
                'message' => 'Impossibile eliminare la slide.',
            ]);
        endif;

        $removed = $result->first();

        $recorded = $this->recordAction(
            action: 'gallery.image.remove',
            ownerType: 'gallery',
            ownerId: (string) Gallery::ID,
            summary: 'Slide eliminata dalla gallery.',
            metadata: [
                'gallery_image_id' => $removed->gallery_image_id,
                'original_name' => $removed->original_name,
                'original_asset_id' => $removed->original_asset_id,
                'display_asset_id' => $removed->display_asset_id,
                'cleanup_complete' => $removed->cleanup_complete,
                'pending_asset_ids' => $removed->pending_asset_ids,
            ]
        );

        $warnings = [];

        if (!$removed->cleanup_complete):
            $warnings[] = 'La pulizia di alcuni file richiede un controllo tecnico.';
        endif;

        if (!$recorded):
            $warnings[] = 'La registrazione nel registro attività non è riuscita.';
        endif;

        if ($warnings !== []):
            $this->redirectWithWarning('/gallery', [
                'message' => 'Slide eliminata. ' . implode(' ', $warnings),
            ]);
        endif;

        $this->redirectWithSuccess('/gallery', [
            'message' => 'Slide eliminata.',
        ]);
    }

    /** Salva impostazioni della gallery */
    public function settings(): void
    {
        if (
            !is_string($_POST['csrf'] ?? null)
            || !$this->isPost(notEmpty: true)
        ):
            $this->redirectWithError('/gallery', [
                'message' => 'Richiesta non valida.',
            ]);
        endif;

        foreach (['slide_duration_seconds', 'layout'] as $field):
            if (!is_string($_POST[$field] ?? null)):
                $this->redirectWithError('/gallery', [
                    'message' => 'Il modulo contiene un valore non valido.',
                ]);
            endif;
        endforeach;

        $seconds = filter_var(
            $this->posted('slide_duration_seconds', false),
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => Gallery::SLIDE_DURATION_MIN,
                    'max_range' => Gallery::SLIDE_DURATION_MAX,
                ],
            ]
        );

        if ($seconds === false):
            $this->redirectWithError('/gallery', [
                'message' => sprintf(
                    'Inserisci una durata intera tra %d e %d secondi.',
                    Gallery::SLIDE_DURATION_MIN,
                    Gallery::SLIDE_DURATION_MAX
                ),
            ]);
        endif;

        $layout = $this->posted('layout', false, '');

        if (!Gallery::isValidLayout($layout)):
            $this->redirectWithError('/gallery', [
                'message' => 'Seleziona un formato valido per la gallery.',
            ]);
        endif;

        $settings = $this->Gallery->settings();

        if ($settings->fails() || !$settings->first()):
            $this->redirectWithError('/gallery', [
                'message' => 'Impossibile recuperare le impostazioni della gallery.',
            ]);
        endif;

        $previous = $settings->first();
        $previousSeconds = (int) $previous->slide_duration_seconds;
        $previousLayout = (string) $previous->layout;

        if ($seconds === $previousSeconds && $layout === $previousLayout):
            $this->redirectWithInfo('/gallery', [
                'message' => 'Le impostazioni sono già aggiornate.',
            ]);
        endif;

        $result = $this->Gallery->saveSettings($seconds, $layout);

        if ($result->fails()):
            $this->redirectWithError('/gallery', [
                'message' => 'Impossibile aggiornare le impostazioni della gallery.',
            ]);
        endif;

        $recorded = $this->recordAction(
            action: 'gallery.settings.update',
            ownerType: 'gallery',
            ownerId: (string) Gallery::ID,
            summary: 'Impostazioni della gallery modificate.',
            metadata: [
                'previous_slide_duration_seconds' => $previousSeconds,
                'slide_duration_seconds' => $seconds,
                'previous_layout' => $previousLayout,
                'layout' => $layout,
            ]
        );

        $this->destroyToken();

        if (!$recorded):
            $this->redirectWithWarning('/gallery', [
                'message' => 'Impostazioni aggiornate, ma registrazione '
                    . 'nel registro attività non riuscita.',
            ]);
        endif;

        $this->redirectWithSuccess('/gallery', [
            'message' => 'Impostazioni della gallery aggiornate.',
        ]);
    }

    private function visibilityResponse(
        bool $success,
        string $message,
        int $status = 200,
        ?bool $isVisible = null
    ): never {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';

        if (str_contains($accept, 'application/json')):
            $this->disableRender();

            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');

            echo json_encode([
                'success' => $success,
                'message' => $message,
                'is_visible' => $isVisible,
            ], JSON_UNESCAPED_UNICODE);

            exit;
        endif;

        if (!$success):
            $this->redirectWithError('/gallery', [
                'message' => $message,
            ]);
        endif;

        $this->redirectWithSuccess('/gallery', [
            'message' => $message,
        ]);
    }
}