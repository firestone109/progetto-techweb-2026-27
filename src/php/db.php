<?php
// Accesso al database con MySQLi (stile a oggetti) e prepared statement.

function configurazione(): array
{
    static $config = null;
    if ($config === null) {
        // Se config.php non è ancora stato creato valgono i dati del modello: con XAMPP bastano, altrove
        // compare la pagina d'errore invece di una pagina bianca.
        $file = __DIR__ . '/config.php';
        $config = require is_file($file) ? $file : __DIR__ . '/config.example.php';
    }
    return $config;
}

function db(): mysqli
{
    static $connessione = null;
    if ($connessione === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $c = configurazione();
        $connessione = new mysqli($c['db_host'], $c['db_utente'], $c['db_password'], $c['db_nome']);
        $connessione->set_charset('utf8mb4');
    }
    return $connessione;
}

// Prepara ed esegue una query. $tipi segue bind_param: i intero, s stringa, d decimale.
function db_esegui(string $sql, string $tipi = '', array $parametri = []): mysqli_stmt
{
    $istruzione = db()->prepare($sql);
    if ($tipi !== '') {
        $istruzione->bind_param($tipi, ...$parametri);
    }
    $istruzione->execute();
    return $istruzione;
}

function db_righe(string $sql, string $tipi = '', array $parametri = []): array
{
    return db_esegui($sql, $tipi, $parametri)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function db_riga(string $sql, string $tipi = '', array $parametri = []): ?array
{
    $riga = db_esegui($sql, $tipi, $parametri)->get_result()->fetch_assoc();
    return $riga ?: null;
}

function db_valore(string $sql, string $tipi = '', array $parametri = []): mixed
{
    $riga = db_esegui($sql, $tipi, $parametri)->get_result()->fetch_row();
    return $riga[0] ?? null;
}

// Restituisce l'id generato dall'ultimo INSERT.
function db_inserisci(string $sql, string $tipi, array $parametri): int
{
    db_esegui($sql, $tipi, $parametri);
    return (int) db()->insert_id;
}

// Esegue $operazioni in una transazione: tutto o niente.
function db_transazione(callable $operazioni): mixed
{
    $db = db();
    $db->begin_transaction();
    try {
        $risultato = $operazioni();
        $db->commit();
        return $risultato;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}
