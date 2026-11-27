<?php

namespace Loom73\Weave\Controllers;

use DateTimeImmutable;
use Loom73\Weave\Models\Rooms;
use Loom73\Woodframe\Ctrl;
use RuntimeException;


class RoomsCtrl extends Ctrl
{
    private Rooms $Rooms;
    protected ?string $ledgerOwnerType = 'room';

    public function __construct($model, $controller, $method)
    {
        parent::__construct($model, $controller, $method);
        $this->requireEditor();

        if(!$this->_model instanceof Rooms):
            throw new RuntimeException('Modello Rooms non disponibile');
        endif;
        $this->Rooms = $this->_model;
    }

    public function index(): void
    {
        $result = $this->Rooms->all('display_order', 'ASC');
        if($result->fails()):
            throw new RuntimeException('Impossibile caricare l\'elenco delle sale', 0, $result->exception());
        endif;

        $this->set('title', 'Gestione Sale');
        $this->set('rooms', $result->all());
    }

    public function edit(int $id = 0): void
    {
        $result = $this->Rooms->getById($id);

        if ($result->fails()) {
            throw new RuntimeException(
                'Impossibile caricare la sala.',
                0,
                $result->exception()
            );
        }

        $room = $result->first();

        if (!$room) {
            $this->redirectWithError('/rooms', [
                'message' => 'La sala richiesta non esiste.',
            ]);
        }

        $this->set('title', 'Modifica sala <span class="hilite">' . $room->name . '</span>');
        $this->set('room', $room);
    }



    /** Room Event Validation */
    private function validateEvent(array $data): array
    {
        $errors = [];

        if ($data['is_visible'] === 1 && $data['event_title'] === '') {
            $errors[] = 'Inserisci il titolo dell’evento prima di mostrare la sala.';
        }

        if (!preg_match('/^.{0,200}$/us', $data['event_title'])) {
            $errors[] = 'Il titolo deve contenere al massimo 200 caratteri.';
        }

        if ($data['event_date'] !== '') {
            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $data['event_date']
            );

            if (!$date || $date->format('Y-m-d') !== $data['event_date']) {
                $errors[] = 'Inserisci una data valida.';
            }
        }

        foreach (['event_start_time', 'event_end_time'] as $field) {
            if (
                $data[$field] !== ''
                && !preg_match(
                    '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/',
                    $data[$field]
                )
            ) {
                $errors[] = 'Inserisci un orario valido.';
                break;
            }
        }

        return $errors;
    }

    public function save(int $id = 0): void
    {
        $this->requireEditor();

        if(!is_string($_POST['csrf']) || ! $this->isPost(notEmpty: true)):
            $this->redirectWithError('/rooms', ['message' => 'Richiesta non valida. Riapri il modulo e riprova.']);
        endif;

        if($id < 1): $this->redirectWithError('/rooms', ['message' => 'Identificativo della sala non valido.']); endif;

        // Load Room
        $result = $this->Rooms->getById($id);
        if($result->fails()): $this->redirectWithError('/rooms', ['message' => 'Impossibile caricare la sala.']); endif;
        if(!$result->first()): $this->redirectWithError('/rooms', ['message' => 'La sala richiesta non esiste.']); endif;

        $editUrl = '/rooms/edit/' . $id;

        // Whitelist: no other POST data goes into the database.
        $fields = [
            'event_title',
            'event_description',
            'event_date',
            'event_start_time',
            'event_end_time',
            'is_visible',
        ];

        // Check that all data is in string format
        foreach ($fields as $field):
            if (isset($_POST[$field]) && !is_string($_POST[$field])):
                $this->redirectWithError($editUrl, ['message' => 'Il modulo contiene un valore non valido.',]);
            endif;
        endforeach;

        // Check visibility value
        $visibility = $this->posted('is_visible', false, '');

        if (!in_array($visibility, ['', '0', '1'], true)) {
            $this->redirectWithError($editUrl, [
                'message' => 'Lo stato di visibilità non è valido.',
            ]);
        }
        // Build Payload
        $data = [
            'event_title' => $this->posted('event_title', false, ''),
            'event_description' => $this->posted('event_description', false, ''),
            'event_date' => $this->posted('event_date', false, ''),
            'event_start_time' => $this->posted('event_start_time', false, ''),
            'event_end_time' => $this->posted('event_end_time', false, ''),
            'is_visible' => $visibility === '1' ? 1 : 0,
        ];

        $app = \codeName();

        // Keep allowed fields to populate form
        // in case validation or saving fail.
        $_SESSION[$app]['rooms_form'][$id] = $data;

        $errors = $this->validateEvent($data);

        if ($errors): $this->redirectWithError($editUrl, ['message' => implode(' ', $errors),]); endif;

        // Optional empty fields are saved as NULL
        $payload = array_map(
            static fn ($value) => $value === '' ? null : $value,
            $data
        );

        $saved = $this->Rooms->updateById($payload, $id);

        if ($saved->fails()): $this->redirectWithError($editUrl, ['message' => 'Salvataggio non riuscito. Riprova.',]); endif;

        $room = $result->first();

        // Normalize data sent to Database
        // So we can store it in Ledger

        $changedFields = [];

        foreach ($payload as $field => $value):
            $previous = $room->{$field};

            // MySQL può restituire numeri come stringhe.
            // Gli orari vengono confrontati nel formato HH:MM:SS.
            $normalize = static function ($value) use ($field): ?string {
                if ($value === null || $value === ''):
                    return null;
                endif;

                $value = (string) $value;

                if (
                    in_array($field, ['event_start_time', 'event_end_time'], true)
                    && strlen($value) === 5
                ) :
                    return $value . ':00';
                endif;

                return $value;
            };

            if ($normalize($previous) !== $normalize($value)):
                $changedFields[] = $field;
            endif;
        endforeach;

        // Save action to ledger
        $this->recordAction(
            action: 'room.update',
            ownerType: $this->ledgerOwnerType,
            ownerId: (string) $id,
            summary: 'Room information updated',
            metadata: ['updated_fields' => $changedFields,]
        );

        unset($_SESSION[$app]['rooms_form'][$id]);
        $this->destroyToken();
        $this->redirectWithSuccess($editUrl, ['message' => 'Informazioni della sala aggiornate.',]);
    }

    /** Modifica posizione della Sala nella vista aggregata */
    public function move(int $id = 0): void
    {
        $this->requireEditor();

        if (
            !is_string($_POST['csrf'] ?? null)
            || !$this->isPost(notEmpty: true)
        ):
            $this->redirectWithError('/rooms', ['message' => 'Richiesta non valida. Riprova dall’elenco delle sale.',]);
        endif;

        if (
            $id < 1
            || !is_string($_POST['direction'] ?? null)
        ) :
            $this->redirectWithError('/rooms', ['message' => 'Spostamento non valido.',]);
        endif;

        $direction = $this->posted('direction', false, '');

        if (!in_array($direction, ['up', 'down'], true)) :
            $this->redirectWithError('/rooms', ['message' => 'Direzione di spostamento non valida.',]);
        endif;

        // Il modello verifica anche che la sala esista.
        $result = $this->Rooms->move($id, $direction);

        if ($result->fails()):
            $this->redirectWithError('/rooms', ['message' => 'Impossibile modificare l’ordine delle sale. Riprova.',]);
        endif;

        $this->destroyToken();

        if ($result->rows === 0):
            $this->redirectWithInfo('/rooms', ['message' => 'La sala è già nella posizione limite.',]);
        endif;

        $change = $result->first();

        $recorded = $this->recordAction(
            action: 'room.reorder',
            ownerType: 'room',
            ownerId: (string) $id,
            summary: 'Ordine di pubblicazione delle sale aggiornato',
            metadata: [
                'direction' => $change->direction,
                'swapped_id' => $change->swapped_id,
                'previous_order' => $change->previous_order,
                'new_order' => $change->new_order,
            ]
        );

        if (!$recorded):
            $this->redirectWithWarning('/rooms', ['message' => 'Ordine aggiornato, ma registrazione  nel registro attività non riuscita.',]);
        endif;

        $this->redirectWithSuccess('/rooms', [
            'message' => 'Ordine di pubblicazione aggiornato.',
        ]);
    }
}