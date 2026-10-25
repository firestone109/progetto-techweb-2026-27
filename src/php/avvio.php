<?php
// Inclusa all'inizio di ogni pagina: carica le librerie, gestisce gli errori e avvia la sessione.

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/template.php';
require_once __DIR__ . '/utilita.php';
require_once __DIR__ . '/sessione.php';
require_once __DIR__ . '/validazione.php';
require_once __DIR__ . '/utenti.php';
require_once __DIR__ . '/annunci.php';
require_once __DIR__ . '/animali.php';
require_once __DIR__ . '/prenotazioni.php';
require_once __DIR__ . '/recensioni.php';
require_once __DIR__ . '/viste.php';

date_default_timezone_set('Europe/Rome');
mb_internal_encoding('UTF-8');

// I dettagli tecnici vanno nel log; l'utente vede solo una pagina d'errore comprensibile.
ini_set('display_errors', configurazione()['debug'] ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    error_log('Home Pals: ' . $e);
    if (configurazione()['debug']) {
        header('Content-Type: text/plain; charset=utf-8', true, 500);
        echo $e;
        exit;
    }
    // La pagina d'errore non deve interrogare di nuovo il database, che potrebbe essere la causa.
    $GLOBALS['errore_grave'] = true;
    errore_http(500);
});

avvia_sessione();
