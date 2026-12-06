<?php
// Scrive o modifica la recensione dell'utente per un soggiorno concluso.

require_once __DIR__ . '/php/avvio.php';

$utente = richiedi_login();
$id_prenotazione = intero_da_get('prenotazione');
$prenotazione = $id_prenotazione === null ? null : prenotazione_per_id($id_prenotazione);
if ($prenotazione === null) {
    errore_http(404);
}
$ruolo = ruolo_in_prenotazione($prenotazione, (int) $utente['id']);
if ($ruolo === null) {
    errore_http(403);
}
if (!prenotazione_recensibile($prenotazione)) {
    imposta_messaggio('errore', 'Puoi recensire solo un soggiorno confermato e già concluso.');
    reindirizza('area-personale.php');
}

$esistente = recensione_di($id_prenotazione, $ruolo);
$altro = utente_per_id($ruolo === 'host' ? (int) $prenotazione['ospite_id'] : (int) $prenotazione['host_id']);
$voto = $esistente === null ? null : (int) $esistente['voto'];
$testo = $esistente['testo'] ?? '';
$errori = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifica_csrf();
    $voto = intero_da_post('voto');
    $testo = testo_post('testo');
    controlla_scelta($errori, 'voto', $voto, [1, 2, 3, 4, 5], 'Voto da 1 a 5');
    controlla_testo($errori, 'testo', $testo, 'La tua recensione', 10, 1000);
    if ($errori === []) {
        recensione_salva($esistente === null ? null : (int) $esistente['id'], $id_prenotazione, $ruolo, $voto, $testo);
        imposta_messaggio('successo', $esistente === null ? 'Recensione pubblicata. Grazie!' : 'Recensione aggiornata.');
        reindirizza('profilo.php?id=' . $altro['id']);
    }
}

$etichette = [1 => '1, pessimo', 2 => '2, scarso', 3 => '3, nella media', 4 => '4, buono', 5 => '5, ottimo'];
$scelte = '';
foreach ($etichette as $valore => $etichetta) {
    $scelte .= componente($valore === $voto ? 'scelta-voto-scelta' : 'scelta-voto', ['valore' => $valore, 'etichetta' => $etichetta]);
}
$titolo_pagina = ($esistente === null ? 'Recensisci ' : 'Modifica la recensione per ') . $altro['nome'];

mostra_pagina([
    'titolo'      => titolo_form($titolo_pagina, $errori),
    'descrizione' => 'Scrivi o modifica la tua recensione per un soggiorno concluso su Home Pals.',
    'keywords'    => 'scrivi recensione, recensione host, recensione pet sitter',
    'indicizza'   => false,
    'attiva'      => 'area',
    'briciole'    => [['Area personale', 'area-personale.php'], [$titolo_pagina, null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/recensione-modifica.html', [
        'titolo_pagina'   => $titolo_pagina,
        'annuncio_id'     => $prenotazione['annuncio_id'],
        'titolo'          => $prenotazione['titolo'],
        'altro_nome'      => $altro['nome'],
        'prenotazione_id' => $id_prenotazione,
        'csrf'            => token_csrf(),
        'testo'           => $testo,
    ] + stato_campi(['voto', 'testo'], $errori), [
        'riepilogo'   => riepilogo_errori($errori),
        'periodo'     => html_periodo($prenotazione['data_inizio'], $prenotazione['data_fine']),
        'scelte_voto' => $scelte,
    ]),
]);
