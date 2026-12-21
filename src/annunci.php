<?php
// Elenco degli annunci con ricerca a faccette (metodo GET: i risultati hanno un URL salvabile).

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

$citta_esatta = $citta === '' ? null : citta_esatta($citta);
$nome_citta = $citta_esatta ?? $citta;
$specie = specie_tutte();
$nome_specie = array_column($specie, 'nome', 'id')[$filtri['specie']] ?? null;
$dove = $citta === '' ? ' in Italia' : ' a ' . $nome_citta;
$scelta = $citta === '' ? 'Scegli la città e candidati!' : 'Scegli le date e candidati!';

// Title, titolo della pagina, descrizione e parole chiave cambiano con la specie e la città cercate.
if ($nome_specie !== null) {
    [$sitter, $dettaglio] = sitter_per_specie($nome_specie);
    $animali = SPECIE_PLURALE[$nome_specie] ?? mb_strtolower($nome_specie);
    $titolo = 'Annunci per ' . $sitter . $dettaglio . $dove;
    $html_titolo = componente('titolo-annunci-specie', ['sitter' => $sitter, 'dettaglio' => $dettaglio . $dove]);
    $descrizione = 'Annunci per ' . $sitter . ($citta === '' ? '' : $dove) . ': ' . $animali
        . ' da accudire a casa loro, in cambio di alloggio gratis. ' . $scelta;
    $keywords = 'annunci ' . $sitter . ', ' . $sitter . ($citta === '' ? '' : ' ' . $nome_citta) . ', ' . $animali . ' da accudire';
} elseif ($citta !== '') {
    $titolo = 'House sitting e pet sitter' . $dove;
    $html_titolo = componente('titolo-annunci-citta', ['citta' => $nome_citta]);
    $descrizione = 'Annunci di house sitting' . $dove . ': case da custodire e animali da accudire in cambio di alloggio gratis. ' . $scelta;
    $keywords = implode(', ', array_map(fn ($k) => $k . ' ' . $nome_citta, ['house sitting', 'pet sitter', 'dog sitter', 'cat sitter']));
} else {
    $titolo = 'Annunci di house sitting e pet sitter';
    $html_titolo = componente('titolo-annunci');
    $descrizione = 'Case da custodire e animali da accudire in tutta Italia, in cambio di alloggio gratis. Scegli città e date e candidati!';
    $keywords = 'annunci house sitting, annunci pet sitter, house sitting gratis, custode di casa, animali da accudire';
}
$titolo_risultati = match ($totale) {
    0 => 'Nessun annuncio trovato',
    1 => '1 annuncio trovato',
    default => $totale . ' annunci trovati',
};

// Filtri da conservare nei link della paginazione.
$query = array_filter([
    'citta'  => $citta,
    'dal'    => $filtri['dal'],
    'al'     => $filtri['al'],
    'specie' => $filtri['specie'],
    'tipo'   => $filtri['tipo'],
], fn ($v) => $v !== null && $v !== '');

// I filtri creano molti indirizzi per gli stessi annunci: ai motori di ricerca si indica quello principale,
// cioè la pagina della città o, senza città, quella della specie. Le ricerche vuote o con una città
// che non esiste non vanno indicizzate.
$indicizza = $totale > 0 && ($citta === '' || $citta_esatta !== null);
$principale = match (true) {
    $citta_esatta !== null => ['citta' => $citta_esatta],
    $nome_specie !== null  => ['specie' => $filtri['specie']],
    default                => [],
};
$solo_pagina = count($query) === count($principale) && $pagina > 1 ? ['pagina' => $pagina] : [];
$canonica = http_build_query($principale + $solo_pagina);

mostra_pagina([
    'titolo'      => $titolo . ($pagina > 1 ? ', pagina ' . $pagina : ''),
    'descrizione' => testo_breve(($pagina > 1 ? 'Pagina ' . $pagina . '. ' : '') . $descrizione, 145),
    'keywords'    => $keywords,
    'indicizza'   => $indicizza,
    'canonico'    => $indicizza ? 'annunci.php' . ($canonica === '' ? '' : '?' . $canonica) : null,
    'ricerca'     => false,
    'attiva'      => 'annunci',
    'briciole'    => [['Annunci', null]],
    'contenuto'   => compila('pages/annunci.html', [
        'citta'            => $citta,
        'dal'              => data_per_campo(testo_get('dal')),
        'al'               => data_per_campo(testo_get('al')),
        'titolo_risultati' => $titolo_risultati,
    ] + stato_campi(['dal', 'al'], $errori), [
        'titolo'         => $html_titolo,
        'opzioni_citta'  => html_opzioni_datalist(citta_con_annunci()),
        'opzioni_specie' => html_opzioni($specie, $filtri['specie']),
        'opzioni_tipo'   => html_opzioni(tipi_alloggio(), $filtri['tipo']),
        'risultati'      => $annunci === []
            ? componente('elenco-vuoto', ['testo' => 'Nessun annuncio corrisponde ai filtri scelti. Prova ad allargare il periodo o a cambiare città.'])
            : componente('griglia-card', [], ['voci' => html_card_annunci($annunci)]),
        'azzera'         => $_GET === [] ? '' : componente('azzera-filtri'),
        'paginazione'    => html_paginazione($pagina, $pagine, $query),
    ]),
]);
