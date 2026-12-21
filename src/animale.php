<?php
// Scheda di un animale, con gli annunci in cui compare.

require_once __DIR__ . '/php/avvio.php';

$id = intero_da_get('id');
$animale = $id === null ? null : animale_per_id($id);
if ($animale === null) {
    errore_http(404);
}

$utente = utente_corrente();
$azioni = '';
if ($utente !== null && (int) $utente['id'] === (int) $animale['proprietario_id']) {
    $azioni .= componente('azione-link', ['classe' => 'pulsante-secondario', 'url' => 'animale-modifica.php?id=' . $id, 'etichetta' => 'Modifica']);
}
if ($azioni !== '' || e_admin()) {
    $azioni .= componente('azione-link', ['classe' => 'pulsante-pericolo', 'url' => 'elimina.php?tipo=animale&id=' . $id, 'etichetta' => 'Elimina']);
}

$inserzioni = annunci_di_animale($id);
$eta = $animale['eta'] === null ? 'Non indicata' : ((int) $animale['eta'] === 1 ? '1 anno' : $animale['eta'] . ' anni');

mostra_pagina([
    'titolo'      => $animale['nome'] . ', ' . mb_strtolower($animale['specie']) . ' di ' . $animale['proprietario_nome'],
    'descrizione' => testo_breve($animale['nome'] . ', ' . mb_strtolower($animale['specie']) . ' da accudire. '
        . preg_replace('/\s+/u', ' ', $animale['note'] ?? testo_dettagli_animale($animale)), 145),
    'keywords'    => $animale['nome'] . ', ' . implode('', sitter_per_specie($animale['specie'])) . ', ' . mb_strtolower($animale['specie']) . ' da accudire, scheda animale',
    'attiva'      => 'annunci',
    'briciole'    => [['Annunci', 'annunci.php'], [$animale['nome'], null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/animale.html', [
        'nome'              => $animale['nome'],
        'specie'            => $animale['specie'],
        'razza'             => $animale['razza'] ?? 'Non indicata',
        'eta'               => $eta,
        'proprietario_id'   => $animale['proprietario_id'],
        'proprietario_nome' => $animale['proprietario_nome'],
    ], [
        'foto'       => $animale['foto'] === null ? '' : componente('foto-dettaglio', ['file' => $animale['foto'], 'alt' => $animale['foto_alt']]),
        'note'       => $animale['note'] === null
            ? componente('testo-paragrafo', ['testo' => 'Il proprietario non ha ancora aggiunto indicazioni.'])
            : html_paragrafi($animale['note']),
        'inserzioni' => $inserzioni === []
            ? componente('elenco-vuoto', ['testo' => $animale['nome'] . ' non compare ancora in nessun annuncio.'])
            : componente('elenco-link', [], ['voci' => compila_elenco('template/componenti/voce-inserzione.html', $inserzioni, fn ($a) => [
                ['id' => $a['id'], 'titolo' => $a['titolo'], 'citta' => $a['citta']],
                ['periodo' => html_periodo($a['data_inizio'], $a['data_fine'])],
            ])]),
        'gestione'   => $azioni === '' ? '' : componente('gestione', ['titolo' => 'Gestisci la scheda'], ['voci' => $azioni]),
    ]),
]);
