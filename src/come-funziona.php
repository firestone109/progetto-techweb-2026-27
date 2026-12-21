<?php
// Domande frequenti: risponde alle ricerche informative sul servizio.

require_once __DIR__ . '/php/avvio.php';

mostra_pagina([
    'titolo'      => 'House sitting: come funziona e quanto costa',
    'descrizione' => 'Cos\'è l\'house sitting, quanto costa e dove lasciare cane e gatto in vacanza: leggi le risposte e pubblica il tuo annuncio!',
    'keywords'    => 'house sitting come funziona, house sitting cos\'è, pet sitter significato, dove lasciare il cane in vacanza, dove lasciare il gatto in vacanza',
    'attiva'      => 'come',
    'briciole'    => [['Come funziona', null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/come-funziona.html'),
]);
