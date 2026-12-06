<?php
// Dichiarazione di accessibilità con canale per le segnalazioni.

require_once __DIR__ . '/php/avvio.php';

mostra_pagina([
    'titolo'      => 'Dichiarazione di accessibilità',
    'descrizione' => 'Lo stato di accessibilità di Home Pals, le scelte fatte per renderlo usabile da tutti e come segnalare un problema.',
    'keywords'    => 'accessibilità, dichiarazione di accessibilità, WCAG 2.2',
    'briciole'    => [['Accessibilità', null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/accessibilita.html'),
]);
