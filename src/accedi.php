<?php
// Accesso: verifica nome utente e password, poi torna alla pagina richiesta.

require_once __DIR__ . '/php/avvio.php';

$ritorno = ritorno_valido($_GET['ritorno'] ?? null);
if (utente_corrente() !== null) {
    reindirizza($ritorno ?? 'area-personale.php');
}

$errori = [];
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifica_csrf();
    $username = testo_post('username');
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';
    if ($username === '') {
        $errori['username'] = 'Compila il campo Nome utente.';
    }
    if ($password === '') {
        $errori['password'] = 'Compila il campo Password.';
    }
    if ($errori === []) {
        $utente = utente_per_username($username);
        if ($utente !== null && password_verify($password, $utente['password_hash'])) {
            accedi_utente((int) $utente['id']);
            imposta_messaggio('successo', 'Ciao ' . $utente['nome'] . ', hai effettuato l\'accesso.');
            reindirizza($ritorno ?? 'area-personale.php');
        }
        // Messaggio unico: non rivela se esiste il nome utente.
        $errori['username'] = 'Nome utente o password non corretti.';
        $errori['password'] = 'Controlla la password e riprova.';
    }
}

mostra_pagina([
    'titolo'      => titolo_form('Accedi', $errori),
    'descrizione' => 'Accedi a Home Pals per gestire le tue inserzioni, i tuoi animali e le tue richieste.',
    'keywords'    => 'accedi, login, area personale',
    'indicizza'   => false,
    'attiva'      => 'accedi',
    'briciole'    => [['Accedi', null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/accedi.html', [
        'azione_query' => $ritorno === null ? '' : '?ritorno=' . rawurlencode($ritorno),
        'csrf'         => token_csrf(),
        'username'     => $username,
    ] + stato_campi(['username', 'password'], $errori), ['riepilogo' => riepilogo_errori($errori)]),
]);
