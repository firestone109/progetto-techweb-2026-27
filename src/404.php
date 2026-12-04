<?php
// Pagina d'errore 404: il file .htaccess la mostra per ogni indirizzo che non esiste.

require_once __DIR__ . '/php/avvio.php';

errore_http(404);
