<?php
// Registrazione di un nuovo account. Al posto del CAPTCHA, un campo trappola che solo i bot compilano.

require_once __DIR__ . '/php/avvio.php';

if (utente_corrente() !== null) {
    reindirizza('area-personale.php');
}

$campi = ['nome', 'citta', 'email', 'username', 'password', 'conferma'];
$dati = array_fill_keys($campi, '');
$errori = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifica_csrf();
    foreach (['nome', 'citta', 'email', 'username'] as $campo) {
        $dati[$campo] = testo_post($campo);
    }
    // La password non si accorcia: gli spazi ai lati fanno parte di ciò che l'utente ha scelto.
    $dati['password'] = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $dati['conferma'] = is_string($_POST['conferma'] ?? null) ? $_POST['conferma'] : '';

    if (testo_post('sito_web') !== '') {
        errore_http(400);
    }

    controlla_testo($errori, 'nome', $dati['nome'], 'Nome', 2, 50);
    controlla_formato($errori, 'nome', $dati['nome'], 'Nome', RE_NOME, MSG_NOME);
    controlla_testo($errori, 'citta', $dati['citta'], 'Città', 2, 50);
    controlla_formato($errori, 'citta', $dati['citta'], 'Città', RE_NOME, MSG_NOME);
    controlla_email($errori, 'email', $dati['email'], 'Indirizzo email');
    if (!isset($errori['email']) && utente_valore_occupato('email', $dati['email'])) {
        $errori['email'] = 'Indirizzo email: esiste già un account con questo indirizzo. Puoi accedere.';
    }
    controlla_testo($errori, 'username', $dati['username'], 'Nome utente', 3, 30);
    controlla_formato($errori, 'username', $dati['username'], 'Nome utente', RE_USERNAME, MSG_USERNAME);
    if (!isset($errori['username']) && utente_valore_occupato('username', $dati['username'])) {
        $errori['username'] = 'Nome utente: è già in uso, scegline un altro.';
    }
    controlla_password($errori, 'password', $dati['password'], 'Password');
    if ($dati['conferma'] === '') {
        $errori['conferma'] = 'Compila il campo Ripeti la password.';
    } elseif ($dati['conferma'] !== $dati['password']) {
        $errori['conferma'] = 'Le due password non coincidono.';
    }

    if ($errori === []) {
        $id = utente_crea($dati);
        accedi_utente($id);
        imposta_messaggio('successo', 'Ciao ' . $dati['nome'] . ', il tuo account è pronto.');
        reindirizza('area-personale.php');
    }
}

mostra_pagina([
    'titolo'      => titolo_form('Crea il tuo account', $errori),
    'descrizione' => 'Registrati su Home Pals per pubblicare inserzioni come host o prenotare case come pet sitter.',
    'keywords'    => 'registrazione, crea account, diventa pet sitter',
    'indicizza'   => false,
    'attiva'      => 'registrati',
    'briciole'    => [['Registrati', null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/registrati.html', [
        'csrf'     => token_csrf(),
        'nome'     => $dati['nome'],
        'citta'    => $dati['citta'],
        'email'    => $dati['email'],
        'username' => $dati['username'],
    ] + stato_campi($campi, $errori), ['riepilogo' => riepilogo_errori($errori)]),
]);
