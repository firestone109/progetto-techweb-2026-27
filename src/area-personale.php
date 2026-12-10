<?php
// Area personale: richieste ricevute e inviate, inserzioni, animali e recensioni dell'utente.

require_once __DIR__ . '/php/avvio.php';

$utente = richiedi_login();
$id = (int) $utente['id'];
$csrf = token_csrf();

$ricevute = tabella_o_vuoto(prenotazioni_ricevute($id), 'tabella-ricevute', 'riga-ricevuta', fn ($p) => [[
    'annuncio_id' => $p['annuncio_id'], 'titolo' => $p['titolo'], 'ospite_id' => $p['ospite_id'],
    'ospite_nome' => $p['ospite_nome'], 'messaggio' => testo_breve($p['messaggio'], 200),
], [
    'stato'  => html_stato($p['stato'], STATI_PRENOTAZIONE[$p['stato']]),
    'azioni' => $p['stato'] === 'in_attesa' && $p['data_inizio'] > oggi() ? azioni([
        azione_prenotazione($csrf, $p, 'conferma', 'Conferma', 'pulsante-primario', 'la richiesta di ' . $p['ospite_nome']),
        azione_prenotazione($csrf, $p, 'rifiuta', 'Rifiuta', 'pulsante-secondario', 'la richiesta di ' . $p['ospite_nome']),
    ]) : 'Nessuna',
]], 'Non hai ricevuto richieste per le inserzioni in corso.');

$inviate = tabella_o_vuoto(prenotazioni_fatte($id), 'tabella-inviate', 'riga-inviata', fn ($p) => [[
    'annuncio_id' => $p['annuncio_id'], 'titolo' => $p['titolo'], 'citta' => $p['citta'],
    'host_id' => $p['host_id'], 'host_nome' => $p['host_nome'],
], [
    'periodo' => html_periodo($p['data_inizio'], $p['data_fine']),
    'stato'   => html_stato($p['stato'], STATI_PRENOTAZIONE[$p['stato']]),
    'azioni'  => in_array($p['stato'], ['in_attesa', 'confermata'], true) && $p['data_inizio'] > oggi()
        ? azioni([azione_prenotazione($csrf, $p, 'annulla', 'Annulla', 'pulsante-pericolo', 'la richiesta per ' . $p['titolo'])])
        : 'Nessuna',
]], 'Non hai ancora inviato richieste. Cerca una casa tra le inserzioni.');

$inserzioni = tabella_o_vuoto(annunci_di_utente($id), 'tabella-inserzioni', 'riga-inserzione', fn ($a) => [[
    'id' => $a['id'], 'titolo' => $a['titolo'], 'richieste' => $a['richieste'],
], [
    'periodo' => html_periodo($a['data_inizio'], $a['data_fine']),
    'stato'   => html_stato($a['stato'], TESTI_STATO_ANNUNCIO[$a['stato']]),
    'azioni'  => azioni([
        link_azione('annuncio-modifica.php?id=' . $a['id'], 'Modifica', 'pulsante-secondario', $a['titolo']),
        // Con un soggiorno confermato l'inserzione resta: contiene le recensioni di altre persone.
        in_array($a['stato'], ['assegnata', 'conclusa'], true) ? ''
            : link_azione('elimina.php?tipo=annuncio&id=' . $a['id'], 'Elimina', 'pulsante-pericolo', $a['titolo']),
    ]),
]], 'Non hai ancora pubblicato inserzioni.');

$animali = tabella_o_vuoto(animali_di_utente($id), 'tabella-animali', 'riga-animale', fn ($a) => [[
    'id' => $a['id'], 'nome' => $a['nome'], 'dettagli' => testo_dettagli_animale($a),
], [
    'azioni' => azioni([
        link_azione('animale-modifica.php?id=' . $a['id'], 'Modifica', 'pulsante-secondario', $a['nome']),
        link_azione('elimina.php?tipo=animale&id=' . $a['id'], 'Elimina', 'pulsante-pericolo', $a['nome']),
    ]),
]], 'Non hai ancora aggiunto animali. Aggiungili prima di pubblicare un\'inserzione.');

$recensioni = tabella_o_vuoto(recensioni_scritte($id), 'tabella-recensioni', 'riga-recensione', fn ($r) => [[
    'destinatario_id' => $r['destinatario_id'], 'destinatario_nome' => $r['destinatario_nome'],
    'annuncio_id' => $r['annuncio_id'], 'titolo' => $r['titolo'], 'voto' => $r['voto'],
], [
    'azioni' => azioni([
        link_azione('recensione-modifica.php?prenotazione=' . $r['prenotazione_id'], 'Modifica', 'pulsante-secondario', 'la recensione per ' . $r['destinatario_nome']),
        link_azione('elimina.php?tipo=recensione&id=' . $r['id'], 'Elimina', 'pulsante-pericolo', 'la recensione per ' . $r['destinatario_nome']),
    ]),
]], 'Non hai ancora scritto recensioni.');

$da_recensire = recensioni_da_scrivere($id);
$html_da_recensire = $da_recensire === [] ? '' : componente('sezione-da-recensire', [], [
    'voci' => compila_elenco('template/componenti/voce-da-recensire.html', $da_recensire, fn ($r) => [[
        'prenotazione_id' => $r['prenotazione_id'], 'altro_nome' => $r['altro_nome'], 'titolo' => $r['titolo'],
        'ruolo' => $r['ruolo'] === 'host' ? 'host' : 'pet sitter',
    ], [
        'data' => html_data($r['data_fine']),
    ]]),
]);

mostra_pagina([
    'titolo'      => 'Area personale',
    'descrizione' => 'Gestisci inserzioni, animali, richieste e recensioni del tuo account Home Pals.',
    'keywords'    => 'area personale, le mie inserzioni, le mie richieste',
    'indicizza'   => false,
    'attiva'      => 'area',
    'briciole'    => [['Area personale', null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/area-personale.html', ['nome' => $utente['nome'], 'id' => $id], [
        'voce_da_recensire' => $da_recensire === [] ? '' : componente('voce-indice-recensioni'),
        'da_recensire' => $html_da_recensire,
        'ricevute'     => $ricevute,
        'inviate'      => $inviate,
        'inserzioni'   => $inserzioni,
        'animali'      => $animali,
        'recensioni'   => $recensioni,
    ]),
]);
