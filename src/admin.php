<?php
// Amministrazione: elenco di account, inserzioni e recensioni con le azioni di moderazione.

require_once __DIR__ . '/php/avvio.php';

$admin = richiedi_admin();
$utenti = utenti_tutti();
$annunci = annunci_tutti();
$recensioni = recensioni_tutte();

mostra_pagina([
    'titolo'      => 'Amministrazione',
    'descrizione' => 'Moderazione di account, inserzioni e recensioni di Home Pals.',
    'keywords'    => 'amministrazione, moderazione',
    'indicizza'   => false,
    'attiva'      => 'admin',
    'briciole'    => [['Amministrazione', null]],
    'contenuto'   => compila('pages/admin.html', [
        'n_utenti'     => count($utenti),
        'n_annunci'    => count($annunci),
        'n_recensioni' => count($recensioni),
    ], [
        'utenti' => tabella_o_vuoto($utenti, 'tabella-admin-utenti', 'riga-admin-utente', fn ($u) => [[
            'id' => $u['id'], 'nome' => $u['nome'], 'username' => $u['username'], 'citta' => $u['citta'],
            'ruolo' => $u['ruolo'] === 'admin' ? 'Amministrazione' : 'Utente', 'annunci' => $u['annunci'],
        ], [
            'azioni' => (int) $u['id'] === (int) $admin['id'] ? 'Nessuna'
                : azioni([link_azione('elimina.php?tipo=utente&id=' . $u['id'], 'Elimina', 'pulsante-pericolo', "l'account di " . $u['nome'])]),
        ]], 'Nessun account registrato.'),
        'annunci' => tabella_o_vuoto($annunci, 'tabella-admin-annunci', 'riga-admin-annuncio', fn ($a) => [[
            'id' => $a['id'], 'titolo' => $a['titolo'], 'citta' => $a['citta'], 'host_id' => $a['host_id'], 'host_nome' => $a['host_nome'],
        ], [
            'periodo' => html_periodo($a['data_inizio'], $a['data_fine']),
            'stato'   => html_stato($a['stato'], TESTI_STATO_ANNUNCIO[$a['stato']]),
            'azioni'  => azioni([link_azione('elimina.php?tipo=annuncio&id=' . $a['id'], 'Elimina', 'pulsante-pericolo', $a['titolo'])]),
        ]], 'Nessuna inserzione pubblicata.'),
        'recensioni' => tabella_o_vuoto($recensioni, 'tabella-admin-recensioni', 'riga-admin-recensione', fn ($r) => [[
            'autore_id' => $r['autore_id'], 'autore_nome' => $r['autore_nome'],
            'destinatario_id' => $r['destinatario_id'], 'destinatario_nome' => $r['destinatario_nome'],
            'voto' => $r['voto'], 'testo' => testo_breve($r['testo'], 120),
        ], [
            'azioni' => azioni([link_azione('elimina.php?tipo=recensione&id=' . $r['id'], 'Elimina', 'pulsante-pericolo', 'la recensione di ' . $r['autore_nome'])]),
        ]], 'Nessuna recensione.'),
    ]),
]);
