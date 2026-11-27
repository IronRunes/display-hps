<?php

namespace Loom73\Weave\Controllers;

use Loom73\Woodframe\Ctrl;
use Loom73\Weave\Models\Notice;
use RuntimeException;

class NoticeCtrl extends Ctrl
{
    private Notice $Notice;

    public function __construct($model, $controller, $method)
    {
        parent::__construct($model, $controller, $method);

        $this->requireEditor();

        if (!$this->_model instanceof Notice):
            throw new RuntimeException('Modello Notice non disponibile.');
        endif;

        $this->Notice = $this->_model;
    }

    public function index(): void
    {
        $this->redirect('/notice/edit');
    }

    public function edit(): void
    {
        $result = $this->Notice->getById(1);

        if ($result->fails() || !$result->first()):
            throw new RuntimeException(
                'Impossibile caricare l’avviso generale.'
            );
        endif;

        $notice = $result->first();

        $app = \codeName();
        $previousInput = $_SESSION[$app]['notice_form'] ?? [];

        unset($_SESSION[$app]['notice_form']);

        foreach (['title', 'content'] as $field) :
            if (array_key_exists($field, $previousInput)):
                $notice->{$field} = $previousInput[$field];
            endif;
        endforeach;

        $this->set('title', 'Avviso generale');
        $this->set('notice', $notice);
    }

    public function save(): void
    {
        $editUrl = '/notice/edit';

        if (
            !is_string($_POST['csrf'] ?? null)
            || !$this->isPost(notEmpty: true)
        ) :
            $this->redirectWithError($editUrl, [
                'message' => 'Richiesta non valida. Riapri il modulo e riprova.',
            ]);
        endif;

        $result = $this->Notice->getById(1);

        if ($result->fails() || !$result->first()) :
            $this->redirectWithError($editUrl, [
                'message' => 'Impossibile caricare l’avviso generale.',
            ]);
        endif;

        $notice = $result->first();

        foreach (['title', 'content'] as $field) :
            if (isset($_POST[$field]) && !is_string($_POST[$field])) :
                $this->redirectWithError($editUrl, [
                    'message' => 'Il modulo contiene un valore non valido.',
                ]);
            endif;
        endforeach;

        $data = [
            'title' => $this->posted('title', false, ''),
            'content' => $this->posted('content', false, ''),
        ];

        $app = \codeName();
        $_SESSION[$app]['notice_form'] = $data;

        $errors = $this->validateNotice($data);

        if ($errors) :
            $this->redirectWithError($editUrl, [
                'message' => implode(' ', $errors),
            ]);
        endif;

        $saved = $this->Notice->updateById($data, 1);

        if ($saved->fails()) :
            $this->redirectWithError($editUrl, [
                'message' => 'Salvataggio non riuscito. Riprova.',
            ]);
        endif;

        $changedFields = [];

        foreach ($data as $field => $value) :
            if ((string) $notice->{$field} != $value) :
                $changedFields[] = $field;
            endif;
        endforeach;

        $recorded = true;

        if ($changedFields) :
            $recorded = $this->recordAction(
                action: 'notice.update',
                ownerType: 'notice',
                ownerId: '1',
                summary: 'Avviso generale aggiornato',
                metadata: [
                    'updated_fields' => $changedFields,
                ]
            );
        endif;

        unset($_SESSION[$app]['notice_form']);

        $this->destroyToken();

        if (!$recorded) :
            $this->redirectWithWarning($editUrl, [
                'message' => 'Avviso salvato, ma registrazione nel registro attività non riuscita.',
            ]);
        endif;

        $this->redirectWithSuccess($editUrl, [
            'message' => 'Avviso generale aggiornato.',
        ]);
    }

    private function validateNotice(array $data): array
    {
        $errors = [];

        if ($data['title'] === ''):
            $errors[] = 'Inserisci il titolo dell’avviso.';
        elseif (!preg_match('/^.{1,200}$/us', $data['title'])) :
            $errors[] = 'Il titolo deve contenere al massimo 200 caratteri.';
        endif;

        if ($data['content'] === '') :
            $errors[] = 'Inserisci il contenuto dell’avviso.';
        elseif (strlen($data['content']) > 65535) :
            $errors[] = 'Il contenuto dell’avviso supera la dimensione consentita.';
        endif;

        return $errors;
    }

}