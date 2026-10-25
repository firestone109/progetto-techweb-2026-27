<?php
// Elenco delle inserzioni con ricerca a faccette (metodo GET: i risultati hanno un URL salvabile).

require_once __DIR__ . '/php/avvio.php';

$errori = [];
$citta = mb_substr(testo_get('citta'), 0, 50);
$filtri = ['citta' => $citta, 'dal' => null, 'al' => null, 'specie' => intero_da_get('specie'), 'tipo' => intero_da_get('tipo')];

// Una data non valida non blocca la ricerca: viene ignorata e segnalata accanto al campo.
foreach (['dal' => 'Dal', 'al' => 'Al'] as $campo => $etichetta) {
    $valore = testo_get($campo);
    if ($valore !== '') {
        $filtri[$campo] = controlla_data($errori, $campo, $valore, $etichetta);
    }
}
if ($filtri['dal'] !== null && $filtri['al'] !== null && $filtri['al'] < $filtri['dal']) {
    $errori['al'] = 'Al: deve essere uguale o successiva alla data di inizio.';
    $filtri['al'] = null;
}

$pagina = intero_da_get('pagina') ?? 1;
[$annunci, $totale] = annunci_cerca($filtri, $pagina);
$pagine = max(1, (int) ceil($totale / ANNUNCI_PER_PAGINA));
if ($pagina > $pagine) {
    errore_http(404);
}

$titolo = $citta !== '' ? 'Inserzioni di house sitting a ' . $citta : 'Inserzioni di house sitting e pet sitting';
$titolo_risultati = match ($totale) {
    0 => 'Nessuna inserzione trovata',
    1 => '1 inserzione trovata',
    default => $totale . ' inserzioni trovate',
};

// Filtri da conservare nei link della paginazione.
$query = array_filter([
    'citta'  => $citta,
    'dal'    => $filtri['dal'],
    'al'     => $filtri['al'],
    'specie' => $filtri['specie'],
    'tipo'   => $filtri['tipo'],
], fn ($v) => $v !== null && $v !== '');

mostra_pagina([
    'titolo'      => $titolo . ($pagina > 1 ? ', pagina ' . $pagina : ''),
    'descrizione' => 'Case da custodire e animali da accudire in tutta Italia: cerca per città, periodo, specie e tipo di alloggio.',
    'keywords'    => 'inserzioni house sitting, pet sitter a domicilio, custode di casa, cerca casa da custodire' . ($citta !== '' ? ', ' . $citta : ''),
    'attiva'      => 'annunci',
    'briciole'    => [['Inserzioni', null]],
    'contenuto'   => compila('pages/annunci.html', [
        'titolo'           => $titolo,
        'citta'            => $citta,
        'dal'              => data_per_campo(testo_get('dal')),
        'al'               => data_per_campo(testo_get('al')),
        'titolo_risultati' => $titolo_risultati,
    ] + stato_campi(['dal', 'al'], $errori), [
        'opzioni_citta'  => html_opzioni_datalist(citta_con_annunci()),
        'opzioni_specie' => html_opzioni(specie_tutte(), $filtri['specie']),
        'opzioni_tipo'   => html_opzioni(tipi_alloggio(), $filtri['tipo']),
        'risultati'      => $annunci === []
            ? componente('elenco-vuoto', ['testo' => 'Nessuna inserzione corrisponde ai filtri scelti. Prova ad allargare il periodo o a cambiare città.'])
            : componente('griglia-card', [], ['voci' => html_card_annunci($annunci)]),
        'paginazione'    => html_paginazione($pagina, $pagine, $query),
    ]),
]);
