<?php

namespace Loom73\Weave\Controllers;

use Loom73\Weave\Models\Clocks;
use Loom73\Woodframe\Ctrl;
use RuntimeException;

class ClocksCtrl extends Ctrl
{

    private Clocks $Clocks;

    public function __construct($model, $controller, $method)
    {
        parent::__construct($model, $controller, $method);

        $this->requireEditor();

        if (!$this->_model instanceof Clocks) {
            throw new RuntimeException('Modello Clocks non disponibile.');
        }

        $this->Clocks = $this->_model;
    }

    public function index(): void
    {
        $result = $this->Clocks->all('display_order', 'ASC');

        if ($result->fails()) {
            throw new RuntimeException(
                'Impossibile caricare gli orologi.',
                0,
                $result->exception()
            );
        }

        $this->set('title', 'Gestione orologi');
        $this->set('clocks', $result->all());
        $this->set('skins', Clocks::SKINS);
    }

    public function edit(int $id = 0): void
    {
        $result = $this->Clocks->getById($id);

        if ($result->fails()) {
            throw new RuntimeException(
                'Impossibile caricare l’orologio.',
                0,
                $result->exception()
            );
        }

        $clock = $result->first();

        if (!$clock) {
            $this->redirectWithError('/clocks', [
                'message' => 'L’orologio richiesto non esiste.',
            ]);
        }

        $app = \codeName();
        $previousInput = $_SESSION[$app]['clocks_form'][$id] ?? [];

        unset($_SESSION[$app]['clocks_form'][$id]);

        foreach (['label', 'timezone', 'is_visible', 'skin'] as $field) {
            if (array_key_exists($field, $previousInput)) {
                $clock->{$field} = $previousInput[$field];
            }
        }

        $this->set('title', 'Modifica orologio');
        $this->set('clock', $clock);
        $this->set('skins', Clocks::SKINS);
        $this->set('timezones', Clocks::timezones());
    }

    public function save(int $id = 0): void
    {

        if (!is_string($_POST['csrf'] ?? null) || !$this->isPost(notEmpty: true)) :
            $this->redirectWithError('/clocks', [
                'message' => 'Richiesta non valida. Riapri il modulo e riprova.',
            ]);
        endif;

        if ($id < 1):
            $this->redirectWithError('/clocks', [
                'message' => 'Identificativo dell’orologio non valido.',
            ]);
        endif;

        $result = $this->Clocks->getById($id);

        if ($result->fails()):
            $this->redirectWithError('/clocks', [
                'message' => 'Impossibile caricare l’orologio. Riprova.',
            ]);
        endif;

        $clock = $result->first();

        if (!$clock):
            $this->redirectWithError('/clocks', [
                'message' => 'L’orologio richiesto non esiste.',
            ]);
        endif;

        $editUrl = '/clocks/edit/' . $id;

        foreach (['label', 'timezone', 'is_visible', 'skin'] as $field):
            if (isset($_POST[$field]) && !is_string($_POST[$field])):
                $this->redirectWithError($editUrl, [
                    'message' => 'Il modulo contiene un valore non valido.',
                ]);
            endif;
        endforeach;

        $visibility = $this->posted('is_visible', false, '');

        if (!in_array($visibility, ['', '0', '1'], true)):
            $this->redirectWithError($editUrl, [
                'message' => 'Lo stato di visibilità non è valido.',
            ]);
        endif;

        // Whitelist: posizione e ID non vengono aggiornati dal form.
        $data = [
            'label' => $this->posted('label', false, ''),
            'timezone' => $this->posted('timezone', false, ''),
            'is_visible' => $visibility === '1' ? 1 : 0,
            'skin' => $this->posted('skin', false, ''),
        ];

        $app = \codeName();
        $_SESSION[$app]['clocks_form'][$id] = $data;

        $errors = $this->validateClock($data);

        if ($errors):
            $this->redirectWithError($editUrl, [
                'message' => implode(' ', $errors),
            ]);
        endif;

        $saved = $this->Clocks->updateById($data, $id);

        if ($saved->fails()):
            $this->redirectWithError($editUrl, [
                'message' => 'Salvataggio non riuscito. Riprova.',
            ]);
        endif;

        $changedFields = [];

        foreach ($data as $field => $value):
            if ((string) $clock->{$field} !== (string) $value) :
                $changedFields[] = $field;
            endif;
        endforeach;

        $recorded = true;

        if ($changedFields) {
            $recorded = $this->recordAction(
                action: 'clock.update',
                ownerType: 'clock',
                ownerId: (string) $id,
                summary: 'Configurazione dell’orologio aggiornata',
                metadata: [
                    'updated_fields' => $changedFields,
                ]
            );
        }

        unset($_SESSION[$app]['clocks_form'][$id]);

        $this->destroyToken();

        if (!$recorded):
            $this->redirectWithWarning($editUrl, [
                'message' => 'Orologio salvato, ma registrazione nel registro attività non riuscita.',
            ]);
        endif;

        $this->redirectWithSuccess($editUrl, [
            'message' => 'Configurazione dell’orologio aggiornata.',
        ]);
    }

    public function move(int $id = 0): void
    {

        if (!is_string($_POST['csrf'] ?? null)|| !$this->isPost(notEmpty: true)):
            $this->redirectWithError('/clocks', [
                'message' => 'Richiesta non valida. Riprova dall’elenco.',
            ]);
        endif;

        if ($id < 1 || !is_string($_POST['direction'] ?? null)):
            $this->redirectWithError('/clocks', [
                'message' => 'Spostamento non valido.',
            ]);
        endif;

        $direction = $this->posted('direction', false, '');

        if (!in_array($direction, ['up', 'down'], true)):
            $this->redirectWithError('/clocks', [
                'message' => 'Direzione di spostamento non valida.',
            ]);
        endif;

        $result = $this->Clocks->move($id, $direction);

        if ($result->fails()) :
            $this->redirectWithError('/clocks', [
                'message' => 'Impossibile modificare l’ordine degli orologi.',
            ]);
        endif;

        $this->destroyToken();

        if ($result->rows === 0):
            $this->redirectWithInfo('/clocks', [
                'message' => 'L’orologio è già nella posizione limite.',
            ]);
        endif;

        $change = $result->first();

        $recorded = $this->recordAction(
            action: 'clock.reorder',
            ownerType: 'clock',
            ownerId: (string) $id,
            summary: 'Ordine degli orologi aggiornato',
            metadata: [
                'direction' => $change->direction,
                'swapped_id' => $change->swapped_id,
                'previous_order' => $change->previous_order,
                'new_order' => $change->new_order,
            ]
        );

        if (!$recorded):
            $this->redirectWithWarning('/clocks', [
                'message' => 'Ordine aggiornato, ma registrazione nel registro attività non riuscita.',
            ]);
        endif;

        $this->redirectWithSuccess('/clocks', [
            'message' => 'Ordine degli orologi aggiornato.',
        ]);
    }


    private function validateClock(array $data): array
    {
        $errors = [];

        if ($data['label'] === '') :
            $errors[] = 'Inserisci il nome da mostrare per l’orologio.';
        elseif (!preg_match('/^.{1,100}$/us', $data['label'])):
            $errors[] = 'Il nome deve contenere al massimo 100 caratteri.';
        endif;

        if (!Clocks::isValidTimezone($data['timezone'])):
            $errors[] = 'Seleziona un fuso orario valido.';
        endif;

        if (!Clocks::isValidSkin($data['skin'])):
            $errors[] = 'Seleziona uno stile valido per l’orologio.';
        endif;

        return $errors;
    }
}