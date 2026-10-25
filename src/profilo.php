<?php
// Profilo pubblico: presentazione, inserzioni attive e recensioni ricevute nei due ruoli.

require_once __DIR__ . '/php/avvio.php';

$id = intero_da_get('id');
$profilo = $id === null ? null : utente_per_id($id);
if ($profilo === null) {
    errore_http(404);
}

$utente = utente_corrente();
$azioni = '';
if ($utente !== null && (int) $utente['id'] === $id) {
    $azioni .= componente('azione-link', ['classe' => 'pulsante-secondario', 'url' => 'profilo-modifica.php', 'etichetta' => 'Modifica il profilo']);
} elseif (e_admin()) {
    $azioni .= componente('azione-link', ['classe' => 'pulsante-pericolo', 'url' => 'elimina.php?tipo=utente&id=' . $id, 'etichetta' => "Elimina l'account"]);
}

[$media_host, $n_host] = media_ricevuta($id, 'host');
[$media_sitter, $n_sitter] = media_ricevuta($id, 'ospite');
$inserzioni = annunci_di_utente($id, true);
$nome = $profilo['nome'];

mostra_pagina([
    'titolo'      => 'Profilo di ' . $nome,
    'descrizione' => testo_breve('Profilo utente di ' . $nome . ' su Home Pals: inserzioni e recensioni ricevute come host e come pet sitter.', 145),
    'keywords'    => 'profilo utente, recensioni host, recensioni pet sitter, ' . $nome,
    'briciole'    => [['Profilo di ' . $nome, null]],
    'contenuto'   => compila('pages/profilo.html', [
        'nome'         => $nome,
        'citta'        => $profilo['citta'],
        'media_host'   => testo_media($media_host, $n_host),
        'media_sitter' => testo_media($media_sitter, $n_sitter),
    ], [
        'foto'              => html_foto_profilo($profilo),
        'iscrizione'        => html_data($profilo['creato_il']),
        'bio'               => $profilo['bio'] === null
            ? componente('testo-paragrafo', ['testo' => $nome . ' non ha ancora scritto una presentazione.'])
            : html_paragrafi($profilo['bio']),
        'inserzioni'        => $inserzioni === []
            ? componente('elenco-vuoto', ['testo' => $nome . ' non ha inserzioni attive.'])
            : componente('griglia-card', [], ['voci' => html_card_annunci($inserzioni, true)]),
        'recensioni_host'   => html_recensioni(recensioni_ricevute($id, 'host'), $nome . ' non ha ancora ricevuto recensioni come host.'),
        'recensioni_sitter' => html_recensioni(recensioni_ricevute($id, 'ospite'), $nome . ' non ha ancora ricevuto recensioni come pet sitter.'),
        'gestione'          => $azioni === '' ? '' : componente('gestione', ['titolo' => 'Gestisci il profilo'], ['voci' => $azioni]),
    ]),
]);
