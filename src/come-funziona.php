<?php
// Domande frequenti: risponde alle ricerche informative sul servizio.

require_once __DIR__ . '/php/avvio.php';

mostra_pagina([
    'titolo'      => 'Come funziona: domande frequenti',
    'descrizione' => 'Come pubblicare un\'inserzione, trovare una casa da custodire, scegliere un pet sitter e lasciare una recensione su Home Pals.',
    'keywords'    => 'come funziona house sitting, chi accudisce il gatto in vacanza, pet sitter gratis, domande frequenti',
    'attiva'      => 'come',
    'briciole'    => [['Come funziona', null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/come-funziona.html'),
]);
