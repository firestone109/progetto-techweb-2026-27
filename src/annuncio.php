<?php
// Dettaglio di un annuncio e invio di una richiesta di prenotazione (POST sulla stessa pagina).

require_once __DIR__ . '/php/avvio.php';

$id = intero_da_get('id');
$annuncio = $id === null ? null : annuncio_per_id($id);
if ($annuncio === null) {
    errore_http(404);
}
$utente = utente_corrente();
$motivo = motivo_non_prenotabile($annuncio, $utente);

$errori = [];
$messaggio = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifica_csrf();
    $utente = richiedi_login();
    if ($motivo !== null) {
        imposta_messaggio('errore', $motivo);
        reindirizza('annuncio.php?id=' . $id);
    }
    $messaggio = testo_post('messaggio');
    controlla_testo($errori, 'messaggio', $messaggio, 'Messaggio', 10, 1000);
    if ($errori === []) {
        prenotazione_crea($id, (int) $utente['id'], $messaggio);
        imposta_messaggio('successo', 'Richiesta inviata a ' . $annuncio['host_nome'] . '. Trovi lo stato nella tua area personale.');
        reindirizza('annuncio.php?id=' . $id);
    }
}

// Riquadro della prenotazione: form, invito ad accedere o motivo per cui non è possibile.
if ($motivo !== null) {
    $html_prenotazione = componente('testo-paragrafo', ['testo' => $motivo]);
} elseif ($utente === null) {
    $html_prenotazione = componente('invito-accesso', ['ritorno' => 'annuncio.php?id=' . $id]);
} else {
    $html_prenotazione = componente('form-prenotazione', [
        'id' => $id, 'csrf' => token_csrf(), 'host_nome' => $annuncio['host_nome'], 'messaggio' => $messaggio,
    ] + stato_campi(['messaggio'], $errori), ['riepilogo' => riepilogo_errori($errori)]);
}

// Azioni per il proprietario e per l'amministratore.
$azioni = '';
$proprietario = $utente !== null && (int) $utente['id'] === (int) $annuncio['host_id'];
if ($proprietario) {
    $azioni .= componente('azione-link', ['classe' => 'pulsante-secondario', 'url' => 'annuncio-modifica.php?id=' . $id, 'etichetta' => 'Modifica']);
}
if (($proprietario && !$annuncio['assegnato']) || e_admin()) {
    $azioni .= componente('azione-link', ['classe' => 'pulsante-pericolo', 'url' => 'elimina.php?tipo=annuncio&id=' . $id, 'etichetta' => 'Elimina']);
}

$foto = annuncio_foto($id);
$animali = annuncio_animali($id);
$servizi = array_column(annuncio_servizi($id), 'nome');
[$media, $numero] = media_ricevuta((int) $annuncio['host_id'], 'host');
$host = ['nome' => $annuncio['host_nome'], 'foto' => $annuncio['host_foto']];

// Title e descrizione per i motori di ricerca: la città si aggiunge solo se il titolo non la contiene già.
$titolo = $annuncio['titolo'] . (mb_stripos($annuncio['titolo'], $annuncio['citta']) === false ? ' a ' . $annuncio['citta'] : '');
$inizio = 'House sitting a ' . $annuncio['citta'] . '. ';
$invito = $annuncio['stato'] === 'disponibile' ? ' Candidati!' : '';
$estratto = testo_breve(preg_replace('/\s+/u', ' ', $annuncio['descrizione']), 145 - mb_strlen($inizio . $invito));
$ricerche = array_unique(['house sitting', 'pet sitter', ...array_map(fn ($a) => sitter_per_specie($a['specie'])[0], $animali)]);

mostra_pagina([
    'titolo'      => titolo_form(testo_breve($titolo, $errori === [] ? MAX_TITLE : MAX_TITLE - mb_strlen('Errore: ')), $errori),
    'descrizione' => $inizio . $estratto . $invito,
    'keywords'    => implode(', ', [$annuncio['titolo'], ...array_map(fn ($r) => $r . ' ' . $annuncio['citta'], $ricerche),
        mb_strtolower($annuncio['tipo']), ...array_unique(array_map(fn ($a) => mb_strtolower($a['specie']), $animali))]),
    'attiva'      => 'annunci',
    'briciole'    => [['Annunci', 'annunci.php'], [$annuncio['titolo'], null]],
    'contenuto'   => compila('pages/annuncio.html', [
        'titolo'     => $annuncio['titolo'],
        'citta'      => $annuncio['citta'],
        'tipo'       => $annuncio['tipo'],
        'notti'      => testo_notti($annuncio['data_inizio'], $annuncio['data_fine']),
        'host_id'    => $annuncio['host_id'],
        'host_nome'  => $annuncio['host_nome'],
        'host_citta' => $annuncio['host_citta'],
        'host_media' => testo_media($media, $numero),
    ], [
        'stato'        => html_stato($annuncio['stato'], TESTI_STATO_ANNUNCIO[$annuncio['stato']]),
        'periodo'      => html_periodo($annuncio['data_inizio'], $annuncio['data_fine']),
        'galleria'     => $foto === [] ? '' : componente('galleria', [], [
            'voci' => compila_elenco('template/componenti/galleria-foto.html', $foto, fn ($f) => [['file' => $f['file'], 'alt' => $f['alt']]]),
        ]),
        'descrizione'  => html_paragrafi($annuncio['descrizione']),
        'servizi'      => $servizi === [] ? 'Nessun servizio indicato' : componente('elenco-semplice', [], [
            'voci' => compila_elenco('template/componenti/voce.html', $servizi, fn ($s) => [['testo' => $s]]),
        ]),
        'animali'      => html_card_animali($animali, 'In questa casa non ci sono animali da accudire: solo piante e tanta tranquillità.'),
        'recensioni'   => html_recensioni(recensioni_ricevute((int) $annuncio['host_id'], 'host'), $annuncio['host_nome'], 'host'),
        'host_foto'    => html_foto_profilo($host),
        'prenotazione' => $html_prenotazione,
        'gestione'     => $azioni === '' ? '' : componente('gestione', ['titolo' => "Gestisci l'annuncio"], ['voci' => $azioni]),
    ]),
]);
