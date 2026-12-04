<?php
// Pagina iniziale: presentazione, ricerca rapida e ultime inserzioni.

require_once __DIR__ . '/php/avvio.php';

$annunci = annunci_recenti(4);

mostra_pagina([
    'home'        => true,
    'titolo'      => 'Home Pals: house sitting e pet sitting in Italia',
    'descrizione' => 'Trova chi si prende cura della tua casa e dei tuoi animali mentre sei via, oppure soggiorna gratis facendo il pet sitter.',
    'keywords'    => 'house sitting, pet sitting, pet sitter a domicilio, custode di casa, animali in vacanza',
    'attiva'      => 'home',
    'contenuto'   => compila('pages/home.html', ['oggi' => oggi(), 'url_pubblica' => url_riservato('annuncio-modifica.php')], [
        'opzioni_specie' => html_opzioni(specie_tutte(), null),
        'opzioni_citta'  => html_opzioni_datalist(citta_con_annunci()),
        'annunci'        => $annunci === []
            ? componente('elenco-vuoto', ['testo' => 'Al momento non ci sono inserzioni disponibili. Torna a trovarci presto!'])
            : componente('griglia-card', [], ['voci' => html_card_annunci($annunci)]),
    ]),
]);
