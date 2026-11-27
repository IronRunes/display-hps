<?php
/** Library of Generic Labels the system can use.
 *  Check documentation/labels.md for naming conventions we like to use *
 * */

/** Generic DB Labels */
const MSG_QUERY_FAIL = 'Failed to execute query on the database.';
const MSG_QUERY_SUCCESS = 'Query on the database was successful.';
const MSG_DUPLICATE_ENTRY = 'Duplicate entry found.';

/** User access control labels */
const MSG_ACCESS_USER_NOT_FOUND = 'Nome utente o password errati.';
const MSG_ACCESS_SUCCESS = 'Accesso abilitato.';
const MSG_ACCESS_WRONG_PASSWORD = 'Nome utente o password errati.';
const MSG_ACCESS_INACTIVE = 'Nome utente o password errati.';
const MSG_ACCESS_RECOVERY = 'Recupero Password';
const MSG_CANNOT_SET_RECOVERY_CODE = 'Impossibile impostare il codice di recupero. Contatta l\'amministratore di sistema.';
const MSG_RECOVERY_EMAIL_SENT = 'Se esiste un account associato all’indirizzo indicato, riceverai un’email con le istruzioni. Clicca sul link contenuto nell’email per reimpostare la password.';
const MSG_EMAIL_FAILED_SEND = 'Si è verificato un errore durante l’invio dell’email.';
const MSG_RECOVERY_CODE_INVALID = 'Il codice di recupero non è valido.';
const MSG_RECOVERY_CODE_MISSING = 'Il codice di recupero è mancante.';
const MSG_USER_RECOVERY_FAIL = 'Non è stato possibile reimpostare la password.';
const MSG_USER_RECOVERY_SUCCESS = 'La password è stata reimpostata correttamente.';
const MSG_RECOVERY_CODE_EXPIRED = 'Il codice di recupero è scaduto.';
const MSG_NOTHING_TO_UPDATE = 'Nessun dato ricevuto. Non è stato effettuato alcun aggiornamento.';
const MSG_PROFILE_UPDATE_FAILED = 'Non è stato possibile aggiornare il profilo.';
const MSG_AVATAR_UPLOAD_FAILED = 'Non è stato possibile caricare l’immagine del profilo.';
const MSG_PROFILE_UPDATE_SUCCESS = 'Il profilo è stato aggiornato correttamente.';

const MSG_PDO_POTENTIAL_DUPLICATE = ' (Possibile duplicato o conflitto tra i dati)';

const MSG_TITLES = [
    'H_EDIT_PROFILE' => 'Modifica profilo',
    'H_EDIT_USER' => 'Modifica utente',
    'H_CREATE_USER' => 'Crea utente',
    'H_RECOVER_PWD' => 'Recupero password',
    'H_RESET_PWD' => 'Reimposta password',
    'H_USER_LOGIN' => 'Accedi',
    'H_USER_LIST' => 'Elenco utenti',
];

/** Frontend Labels **/
const FE_LABELS = [
    'LBL_SAVE' => 'Salva',
    'LBL_USERNAME' => 'Nome utente',
    'LBL_PASSWORD' => 'Password',
    'LBL_EMAIL' => 'Email',
    'LBL_ROLE' => 'Ruolo',
    'LBL_CHOOSE_ROLE' => 'Seleziona ruolo',
    'LBL_ROLES' => 'Ruoli',
    'LBL_PROFILE' => 'Profilo',
    'LBL_ACTIVE' => 'Attivo',
    'LBL_INACTIVE' => 'Inattivo',
    'LBL_NEW_PASSWORD' => 'Nuova Password',
    'LBL_NEW_PASSWORD_CONFIRM' => 'Conferma la nuova password',
    'LBL_FOR' => 'per',
    'LBL_LOST_PASSWORD' => 'Ho perso la mia password',
    'LBL_SEND_PASSWORD_RESET' => 'Inviami il link',
    'LBL_RETURN_TO_LOGIN' => 'Torna al Login',
    'LBL_PWD_RECOVERY_INSTRUCTIONS' => 'Inserisci il tuo nome utente o la casella email usata per il tuo account.',
];