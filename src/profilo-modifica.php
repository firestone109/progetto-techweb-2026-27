<?php
// Modifica dei dati del profilo e cambio della password (due form sulla stessa pagina).

require_once __DIR__ . '/php/avvio.php';

$utente = richiedi_login();
$id = (int) $utente['id'];
$dati = [
    'nome'  => $utente['nome'],
    'citta' => $utente['citta'],
    'bio'   => $utente['bio'] ?? '',
    'email' => $utente['email'],
    'foto'  => $utente['foto'],
];
$errori_profilo = [];
$errori_password = [];
$rimuovi_foto = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifica_csrf();
    if (testo_post('azione') === 'password') {
        $attuale = is_string($_POST['attuale'] ?? null) ? $_POST['attuale'] : '';
        $nuova = is_string($_POST['nuova'] ?? null) ? $_POST['nuova'] : '';
        $conferma = is_string($_POST['conferma'] ?? null) ? $_POST['conferma'] : '';
        if ($attuale === '') {
            $errori_password['attuale'] = 'Compila il campo Password attuale.';
        } elseif (!password_verify($attuale, $utente['password_hash'])) {
            $errori_password['attuale'] = 'Password attuale: non è corretta.';
        }
        controlla_password($errori_password, 'nuova', $nuova, 'Nuova password');
        if ($conferma === '') {
            $errori_password['conferma'] = 'Compila il campo Ripeti la nuova password.';
        } elseif ($conferma !== $nuova) {
            $errori_password['conferma'] = 'Le due password non coincidono.';
        }
        if ($errori_password === []) {
            utente_aggiorna_password($id, $nuova);
            session_regenerate_id(true);
            imposta_messaggio('successo', 'Password cambiata.');
            reindirizza('profilo-modifica.php');
        }
    } else {
        foreach (['nome', 'citta', 'bio', 'email'] as $campo) {
            $dati[$campo] = testo_post($campo);
        }
        $rimuovi_foto = testo_post('rimuovi_foto') === 'si';
        controlla_testo($errori_profilo, 'nome', $dati['nome'], 'Nome', 2, 50);
        controlla_formato($errori_profilo, 'nome', $dati['nome'], 'Nome', RE_NOME, MSG_NOME);
        controlla_testo($errori_profilo, 'citta', $dati['citta'], 'Città', 2, 50);
        controlla_formato($errori_profilo, 'citta', $dati['citta'], 'Città', RE_NOME, MSG_NOME);
        controlla_testo($errori_profilo, 'bio', $dati['bio'], 'Presentazione', 0, 1000, false);
        controlla_email($errori_profilo, 'email', $dati['email'], 'Indirizzo email');
        if (!isset($errori_profilo['email']) && utente_valore_occupato('email', $dati['email'], $id)) {
            $errori_profilo['email'] = 'Indirizzo email: è già usato da un altro account.';
        }
        $file = file_post('foto');
        if ($file !== null && ($errore = errore_foto($file)) !== null) {
            $errori_profilo['foto'] = $errore;
        }
        if ($errori_profilo === []) {
            $vecchia = $dati['foto'];
            if ($file !== null) {
                $dati['foto'] = salva_foto($file, 'profilo');
            } elseif ($rimuovi_foto) {
                $dati['foto'] = null;
            }
            utente_aggiorna($id, $dati);
            if ($vecchia !== $dati['foto']) {
                elimina_foto_se_inutilizzata($vecchia);
            }
            imposta_messaggio('successo', 'Profilo aggiornato.');
            reindirizza('profilo.php?id=' . $id);
        }
        if ($file !== null && !isset($errori_profilo['foto'])) {
            $errori_profilo['foto'] = 'Foto profilo: correggi gli altri campi e seleziona di nuovo la foto.';
        }
    }
}

$errori = $errori_profilo + $errori_password;

mostra_pagina([
    'titolo'      => titolo_form('Modifica il profilo', $errori),
    'descrizione' => 'Modifica i dati del tuo profilo Home Pals, cambia la password o elimina l\'account.',
    'keywords'    => 'modifica profilo, cambia password, elimina account',
    'indicizza'   => false,
    'attiva'      => 'area',
    'briciole'    => [['Area personale', 'area-personale.php'], ['Modifica il profilo', null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/profilo-modifica.html', [
        'id'    => $id,
        'csrf'  => token_csrf(),
        'nome'  => $dati['nome'],
        'citta' => $dati['citta'],
        'bio'   => $dati['bio'],
        'email' => $dati['email'],
    ] + stato_campi(['nome', 'citta', 'bio', 'foto', 'email'], $errori_profilo)
      + stato_campi(['attuale', 'nuova', 'conferma'], $errori_password), [
        'riepilogo_profilo'  => riepilogo_errori($errori_profilo),
        'riepilogo_password' => riepilogo_errori($errori_password),
        'foto_attuale'       => $dati['foto'] === null ? '' : componente($rimuovi_foto ? 'foto-attuale-scelta' : 'foto-attuale', [
            'file' => $dati['foto'], 'alt' => 'Foto profilo di ' . $utente['nome'],
        ]),
    ]),
]);
