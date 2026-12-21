<?php
// Modello del file di configurazione: copiarlo in config.php e compilarlo.
// config.php non va messo sotto controllo di versione.
//
// XAMPP (Windows): host localhost, utente root, password vuota,
// database creato a mano (per esempio "homepals").
// Server tecweb: host localhost, database e utente uguali alla propria login,
// password nel file di testo presente nella propria home.

return [
    'db_host'     => 'localhost',
    'db_nome'     => 'homepals',
    'db_utente'   => 'root',
    'db_password' => '',
    // Indirizzo pubblico del sito, per esempio 'https://www.esempio.it/homepals'. Serve solo per rel="canonical",
    // che i motori di ricerca preferiscono completo. Vuoto: il canonical resta relativo. I link sono sempre relativi.
    'url_sito'    => '',
    // true solo in locale: mostra i dettagli tecnici degli errori.
    'debug'       => false,
];
