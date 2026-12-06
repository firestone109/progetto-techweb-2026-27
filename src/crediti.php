<?php
// Crediti delle immagini: autore e licenza di ogni foto usata nei dati di prova.

require_once __DIR__ . '/php/avvio.php';

mostra_pagina([
    'titolo'      => 'Crediti delle immagini',
    'descrizione' => 'Autori e licenze aperte delle foto usate su Home Pals: inserzioni, animali e profili di prova.',
    'keywords'    => 'crediti, licenze, Creative Commons, Wikimedia Commons',
    'briciole'    => [['Crediti delle immagini', null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/crediti.html'),
]);
