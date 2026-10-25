<?php
// Aggiunge (senza id) o modifica (con id) la scheda di un animale dell'utente.

require_once __DIR__ . '/php/avvio.php';

$utente = richiedi_login();
$id = intero_da_get('id');
$animale = null;
if ($id !== null) {
    $animale = animale_per_id($id);
    if ($animale === null) {
        errore_http(404);
    }
    if ((int) $animale['proprietario_id'] !== (int) $utente['id']) {
        errore_http(403);
    }
}

$specie = specie_tutte();
$dati = [
    'nome'     => $animale['nome'] ?? '',
    'specie'   => isset($animale['specie_id']) ? (int) $animale['specie_id'] : null,
    'razza'    => $animale['razza'] ?? '',
    'eta'      => isset($animale['eta']) ? (string) $animale['eta'] : '',
    'note'     => $animale['note'] ?? '',
    'foto'     => $animale['foto'] ?? null,
    'foto_alt' => $animale['foto_alt'] ?? '',
];
$rimuovi_foto = false;
$errori = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifica_csrf();
    foreach (['nome', 'razza', 'eta', 'note', 'foto_alt'] as $campo) {
        $dati[$campo] = testo_post($campo);
    }
    $dati['specie'] = intero_da_post('specie');
    $rimuovi_foto = testo_post('rimuovi_foto') === 'si';

    controlla_testo($errori, 'nome', $dati['nome'], 'Nome', 2, 40);
    controlla_scelta($errori, 'specie', $dati['specie'], array_map('intval', array_column($specie, 'id')), 'Specie');
    controlla_testo($errori, 'razza', $dati['razza'], 'Razza', 2, 50, false);
    $eta = controlla_intero($errori, 'eta', $dati['eta'], 'Età in anni', 0, 40, false);
    controlla_testo($errori, 'note', $dati['note'], 'Abitudini e cure', 0, 1000, false);

    $file = file_post('foto');
    if ($file !== null && ($errore = errore_foto($file)) !== null) {
        $errori['foto'] = $errore;
    }
    // Il testo alternativo serve se resta una foto: nuova o già presente.
    $resta_foto = $file !== null || ($dati['foto'] !== null && !$rimuovi_foto);
    controlla_testo_alternativo($errori, 'foto_alt', $dati['foto_alt'], $resta_foto);

    if ($errori === []) {
        $vecchia_foto = $dati['foto'];
        if ($file !== null) {
            $dati['foto'] = salva_foto($file, 'animale');
        } elseif ($rimuovi_foto) {
            $dati['foto'] = null;
        }
        if ($dati['foto'] === null) {
            $dati['foto_alt'] = null;
        }
        $dati['eta'] = $eta;
        $id = animale_salva($id, (int) $utente['id'], $dati);
        if ($vecchia_foto !== $dati['foto']) {
            elimina_foto_se_inutilizzata($vecchia_foto);
        }
        imposta_messaggio('successo', $animale === null ? 'Scheda di ' . $dati['nome'] . ' creata.' : 'Modifiche salvate.');
        reindirizza('animale.php?id=' . $id);
    }
    if ($file !== null && !isset($errori['foto'])) {
        $errori['foto'] = 'Foto: correggi gli altri campi e seleziona di nuovo la foto.';
    }
}

$titolo_pagina = $animale === null ? 'Aggiungi un animale' : 'Modifica la scheda di ' . $animale['nome'];

mostra_pagina([
    'titolo'      => titolo_form($titolo_pagina, $errori),
    'descrizione' => 'Aggiungi o modifica la scheda di un tuo animale: specie, età, abitudini, cure e foto.',
    'keywords'    => 'scheda animale, pet sitting, cure animali',
    'indicizza'   => false,
    'attiva'      => 'area',
    'briciole'    => [['Area personale', 'area-personale.php'], [$titolo_pagina, null]],
    'contenuto'   => compila('pages/animale-modifica.html', [
        'titolo_pagina'  => $titolo_pagina,
        'azione'         => $id === null ? 'animale-modifica.php' : 'animale-modifica.php?id=' . $id,
        'csrf'           => token_csrf(),
        'nome'           => $dati['nome'],
        'razza'          => $dati['razza'],
        'eta'            => $dati['eta'],
        'note'           => $dati['note'],
        'foto_alt'       => $dati['foto_alt'] ?? '',
        'etichetta_foto' => $dati['foto'] === null ? 'Foto' : 'Sostituisci la foto',
        'testo_invio'    => $animale === null ? 'Aggiungi l\'animale' : 'Salva le modifiche',
    ] + stato_campi(['nome', 'specie', 'razza', 'eta', 'note', 'foto', 'foto_alt'], $errori), [
        'riepilogo'      => riepilogo_errori($errori),
        'opzioni_specie' => html_opzioni($specie, $dati['specie']),
        'foto_attuale'   => $dati['foto'] === null ? '' : componente($rimuovi_foto ? 'foto-attuale-scelta' : 'foto-attuale', [
            'file' => $dati['foto'], 'alt' => $animale['foto_alt'] ?? '',
        ]),
    ]),
]);
