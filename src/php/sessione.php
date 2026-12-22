<?php
// Sessione, autenticazione, permessi e protezione CSRF.

function avvia_sessione(): void
{
    // Su tecweb il dominio è condiviso da tutti gli studenti: nome dedicato
    // e cookie limitato alla cartella del sito.
    $cartella = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
    session_name('homepals_sessione');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cartella,
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function utente_corrente(): ?array
{
    static $utente = false;
    if ($utente === false) {
        if (defined('ERRORE_GRAVE')) {
            return null;
        }
        $id = $_SESSION['utente_id'] ?? null;
        $utente = is_int($id) ? utente_per_id($id) : null;
        if ($id !== null && $utente === null) {
            // L'account è stato eliminato nel frattempo.
            unset($_SESSION['utente_id']);
        }
    }
    return $utente;
}

function e_admin(): bool
{
    $utente = utente_corrente();
    return $utente !== null && $utente['ruolo'] === 'admin';
}

function accedi_utente(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['utente_id'] = $id;
}

function esci_utente(): void
{
    $_SESSION = [];
    $parametri = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $parametri['path'],
        'secure'   => $parametri['secure'],
        'httponly' => $parametri['httponly'],
        'samesite' => $parametri['samesite'],
    ]);
    session_destroy();
}

// Accetta come indirizzo di ritorno solo pagine del sito (niente redirect verso altri domini).
function ritorno_valido(?string $url): ?string
{
    if ($url !== null && preg_match('/^[a-z-]+\.php(\?[A-Za-z0-9_=&%-]*)?$/', $url)) {
        return $url;
    }
    return null;
}

// Collegamento a una pagina riservata: chi non ha fatto l'accesso passa prima da accedi.php.
function url_riservato(string $pagina): string
{
    return utente_corrente() === null ? 'accedi.php?ritorno=' . rawurlencode($pagina) : $pagina;
}

// Senza accesso mostra la pagina 401, che dopo il login riporta alla pagina richiesta.
function richiedi_login(): array
{
    $utente = utente_corrente();
    if ($utente === null) {
        $pagina = basename($_SERVER['SCRIPT_NAME']);
        $query = $_SERVER['QUERY_STRING'] ?? '';
        $ritorno = $pagina . ($query !== '' ? '?' . $query : '');
        errore_http(401, $ritorno);
    }
    return $utente;
}

function richiedi_admin(): array
{
    $utente = richiedi_login();
    if ($utente['ruolo'] !== 'admin') {
        errore_http(403);
    }
    return $utente;
}

function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Ogni richiesta POST deve riportare il token della sessione.
function verifica_csrf(): void
{
    // Oltre il limite del server (post_max_size) PHP scarta tutto l'invio, token compreso: è una foto troppo grande.
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > MAX_BYTE_FOTO) {
        // Dove gli avvisi sono attivi, PHP ne ha già scritto uno prima della pagina: si toglie.
        if (ob_get_level() > 0) {
            ob_clean();
        }
        errore_http(413);
    }
    $inviato = $_POST['csrf'] ?? '';
    if (!is_string($inviato) || !hash_equals(token_csrf(), $inviato)) {
        errore_http(400);
    }
}

function richiedi_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        errore_http(405);
    }
    verifica_csrf();
}
