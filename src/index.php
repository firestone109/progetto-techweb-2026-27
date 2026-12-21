<?php
// Pagina iniziale: presentazione, ricerca rapida e ultimi annunci.

require_once __DIR__ . '/php/avvio.php';

$annunci = annunci_recenti(4);

mostra_pagina([
    'home'        => true,
    'titolo'      => 'House sitting e pet sitter gratis in Italia',
    'descrizione' => 'Con l\'house sitting una persona di fiducia cura casa e animali gratis, in cambio di alloggio. Pubblica un annuncio o candidati!',
    'keywords'    => 'house sitting, pet sitter, cat sitter, dog sitter, house sitting gratis, custode di casa',
    'attiva'      => 'home',
    'contenuto'   => compila('pages/home.html', ['oggi' => oggi(), 'url_pubblica' => url_riservato('annuncio-modifica.php')], [
        'opzioni_specie' => html_opzioni(specie_tutte(), null),
        'opzioni_citta'  => html_opzioni_datalist(citta_con_annunci()),
        'annunci'        => $annunci === []
            ? componente('elenco-vuoto', ['testo' => 'Al momento non ci sono annunci disponibili. Torna a trovarci presto!'])
            : componente('griglia-card', [], ['voci' => html_card_annunci($annunci)]),
        'esplora'        => html_esplora(citta_disponibili(12), specie_disponibili()),
    ]),
]);
