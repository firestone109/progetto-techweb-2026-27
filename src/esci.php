<?php
// Uscita: solo con POST e token, così un link esterno non può disconnettere l'utente.

require_once __DIR__ . '/php/avvio.php';

richiedi_post();
esci_utente();
session_start();
imposta_messaggio('successo', 'Hai chiuso la sessione. A presto!');
reindirizza('index.php');
