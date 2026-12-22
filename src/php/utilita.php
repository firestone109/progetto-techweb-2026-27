<?php
// Funzioni di supporto: redirect, messaggi, errori HTTP, date, upload.

const CARTELLA_UPLOAD = __DIR__ . '/../assets/upload/';
const URL_UPLOAD = 'assets/upload/';
const MAX_BYTE_FOTO = 2 * 1024 * 1024;
const TIPI_FOTO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// Le schede degli elenchi usano una copia più piccola della foto, con lo stesso nome preceduto da "mini-".
const PREFISSO_MINIATURA = 'mini-';
const LARGHEZZA_MINIATURA = 640;
const MAX_PIXEL_MINIATURA = 16000000;
// Gradi antiorari per raddrizzare la foto, secondo l'orientamento scritto dal telefono nei dati EXIF.
const ROTAZIONI_EXIF = [1 => 0, 3 => 180, 6 => 270, 8 => 90];

const MESI = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio',
    'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];

// Location relativa: il sito funziona in qualunque cartella.
function reindirizza(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

// Messaggio mostrato una sola volta nella pagina successiva (schema Post/Redirect/Get).
function imposta_messaggio(string $tipo, string $testo): void
{
    $_SESSION['messaggio'] = ['tipo' => $tipo, 'testo' => $testo];
}

function prendi_messaggio(): ?array
{
    $messaggio = $_SESSION['messaggio'] ?? null;
    unset($_SESSION['messaggio']);
    return $messaggio;
}

// $ritorno serve solo per il codice 401: è la pagina a cui tornare dopo l'accesso.
function errore_http(int $codice, ?string $ritorno = null): never
{
    $testi = [
        400 => ['Richiesta non valida', 'La richiesta non è valida o la sessione è scaduta. Torna alla pagina precedente e riprova.'],
        401 => ['Accedi per continuare', 'Questa pagina è riservata a chi ha un account. Dopo l\'accesso ci arrivi subito.'],
        403 => ['Accesso non consentito', 'Non hai i permessi per vedere questa pagina.'],
        404 => ['Pagina non trovata', 'Abbiamo seguito le impronte fin qui, ma questa pagina non c\'è: forse è stata eliminata, o l\'indirizzo contiene un errore.'],
        405 => ['Operazione non consentita', 'Questa pagina si usa solo inviando un modulo.'],
        413 => ['Foto troppo grande', 'La foto supera il limite di 2 MB, quindi non abbiamo salvato nulla. Torna alla pagina precedente e scegline una più leggera.'],
        500 => ['Si è verificato un errore', 'Qualcosa non ha funzionato da parte nostra. Riprova tra qualche minuto.'],
    ];
    [$titolo, $testo] = $testi[$codice] ?? $testi[500];
    http_response_code($codice);
    $azioni = $codice === 401
        ? componente('azioni-accesso', ['ritorno' => rawurlencode($ritorno ?? 'area-personale.php')])
        : componente('azioni-errore');
    mostra_pagina([
        'titolo'      => $titolo,
        'descrizione' => $testo,
        'keywords'    => 'errore',
        'indicizza'   => false,
        'inesistente' => $codice === 404,
        'contenuto'   => compila('pages/errore.html', [
            'titolo' => $titolo, 'testo' => $testo, 'codice' => $codice,
        ], [
            'illustrazione' => $codice === 404 ? componente('illustrazione-404') : '',
            'azioni'        => $azioni,
        ]),
    ]);
}

function intero_da_get(string $nome): ?int
{
    $valore = filter_input(INPUT_GET, $nome, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return is_int($valore) ? $valore : null;
}

function intero_da_post(string $nome): ?int
{
    $valore = filter_input(INPUT_POST, $nome, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return is_int($valore) ? $valore : null;
}

// Toglie ciò che un campo di testo non può contenere: byte non UTF-8, che il database rifiuta, e caratteri
// di controllo, non ammessi in XML. Gli a capo valgono un solo carattere, come li conta il browser.
function pulisci_testo(mixed $valore): string
{
    if (!is_string($valore)) {
        return '';
    }
    $testo = str_replace(["\r\n", "\r"], "\n", mb_scrub($valore, 'UTF-8'));
    return trim(preg_replace('/[^\P{Cc}\n\t]|[\x{FFFE}\x{FFFF}]/u', '', $testo));
}

// Testo inviato con un form, sempre come stringa e senza spazi ai lati.
function testo_post(string $nome): string
{
    return pulisci_testo($_POST[$nome] ?? '');
}

function testo_get(string $nome): string
{
    return pulisci_testo($_GET[$nome] ?? '');
}

// Testi di più campi con lo stesso nome (name="campo[chiave]"): [chiave => testo].
function testi_post(string $nome): array
{
    $valori = $_POST[$nome] ?? [];
    return is_array($valori) ? array_map('pulisci_testo', $valori) : [];
}

// Elenco di interi da una casella multipla (name="campo[]").
function interi_post(string $nome): array
{
    $valori = $_POST[$nome] ?? [];
    if (!is_array($valori)) {
        return [];
    }
    $interi = array_filter(array_map(
        fn ($v) => filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
        $valori
    ), 'is_int');
    return array_values(array_unique($interi));
}

function oggi(): string
{
    return date('Y-m-d');
}

function data_italiana(string $data, bool $con_anno = true): string
{
    $t = strtotime($data);
    $testo = (int) date('j', $t) . ' ' . MESI[(int) date('n', $t) - 1];
    return $con_anno ? $testo . ' ' . date('Y', $t) : $testo;
}

// <time> leggibile dalle macchine, testo in italiano.
// rtrim: la data può essere seguita da un punto o da una parentesi, senza spazi in mezzo.
function html_data(string $data, bool $con_anno = true): string
{
    return rtrim(componente('data', ['iso' => substr($data, 0, 10), 'testo' => data_italiana($data, $con_anno)]));
}

function html_periodo(string $inizio, string $fine): string
{
    $stesso_anno = substr($inizio, 0, 4) === substr($fine, 0, 4);
    return rtrim(componente('periodo', [], [
        'inizio' => html_data($inizio, !$stesso_anno),
        'fine'   => html_data($fine),
    ]));
}

// Differenza tra date e non tra secondi: con il passaggio all'ora legale un giorno dura 23 ore.
function notti(string $inizio, string $fine): int
{
    return (int) (new DateTime($inizio))->diff(new DateTime($fine))->format('%r%a');
}

function testo_notti(string $inizio, string $fine): string
{
    return match ($n = notti($inizio, $fine)) {
        0 => 'in giornata',
        1 => '1 notte',
        default => $n . ' notti',
    };
}

// Voti scritti in parole, come suggerito per chi ha difficoltà con i numeri.
function testo_media(?float $media, int $numero): string
{
    if ($numero === 0 || $media === null) {
        return 'Nessuna recensione';
    }
    $voto = rtrim(rtrim(number_format($media, 1, ',', ''), '0'), ',');
    $recensioni = $numero === 1 ? '1 recensione' : $numero . ' recensioni';
    return $voto . ' su 5 (' . $recensioni . ')';
}

function testo_breve(string $testo, int $lunghezza = 140): string
{
    if (mb_strlen($testo) <= $lunghezza) {
        return $testo;
    }
    $taglio = mb_substr($testo, 0, $lunghezza - 1);
    // Se il taglio cade dentro una parola, si torna allo spazio precedente.
    $spazio = mb_strrpos($taglio, ' ');
    if ($spazio !== false && !preg_match('/^\s/u', mb_substr($testo, $lunghezza - 1, 1))) {
        $taglio = mb_substr($taglio, 0, $spazio);
    }
    return preg_replace('/[\s,;:.]+$/u', '', $taglio) . '…';
}

// File inviato con un campo type="file", oppure null se l'utente non ne ha scelto uno.
function file_post(string $nome): ?array
{
    $file = $_FILES[$nome] ?? null;
    if (!is_array($file) || !is_int($file['error'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    return $file;
}

// Controlla errore di upload, dimensione e tipo reale del file (non l'estensione dichiarata).
function errore_foto(array $file): ?string
{
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
        || $file['size'] > MAX_BYTE_FOTO) {
        return 'La foto supera i 2 MB: scegline una più leggera.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'Il caricamento della foto non è riuscito: riprova.';
    }
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    return isset(TIPI_FOTO[$tipo]) ? null : 'La foto deve essere in formato JPEG, PNG o WebP.';
}

// Da chiamare solo dopo errore_foto(): sposta il file con un nome casuale e lo restituisce.
function salva_foto(array $file, string $prefisso): string
{
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $nome = $prefisso . '-' . bin2hex(random_bytes(8)) . '.' . TIPI_FOTO[$tipo];
    if (!move_uploaded_file($file['tmp_name'], CARTELLA_UPLOAD . $nome)) {
        throw new RuntimeException('Impossibile salvare la foto caricata');
    }
    crea_miniatura($nome);
    return $nome;
}

// Se la miniatura non si può creare (estensioni gd o exif assenti, foto già piccola o troppo grande
// per la memoria) il sito funziona lo stesso: le schede mostrano la foto originale.
function crea_miniatura(string $nome): bool
{
    $file = CARTELLA_UPLOAD . $nome;
    $dimensioni = getimagesize($file);
    if ($dimensioni === false || $dimensioni[0] * $dimensioni[1] > MAX_PIXEL_MINIATURA
        || !function_exists('imagecreatefromstring') || !function_exists('exif_read_data')) {
        return false;
    }
    [$larghezza, $altezza, $tipo] = $dimensioni;
    // La copia non conserva i dati EXIF: senza raddrizzarla, una foto fatta col telefono apparirebbe ruotata.
    // La @ evita un avviso nel log quando i dati EXIF sono incompleti.
    $exif = $tipo === IMAGETYPE_JPEG ? @exif_read_data($file) : false;
    $rotazione = ROTAZIONI_EXIF[$exif['Orientation'] ?? 1] ?? null;
    $di_lato = $rotazione === 90 || $rotazione === 270;
    $scala = LARGHEZZA_MINIATURA / ($di_lato ? $altezza : $larghezza);
    if ($rotazione === null || $scala >= 1) {
        return false;
    }
    $foto = imagecreatefromstring(file_get_contents($file));
    if ($foto === false) {
        return false;
    }
    imagepalettetotruecolor($foto);
    $mini = imagescale($foto, (int) round($larghezza * $scala), (int) round($altezza * $scala), IMG_BICUBIC);
    if ($mini !== false && $rotazione !== 0) {
        $mini = imagerotate($mini, $rotazione, 0);
    }
    if ($mini === false) {
        return false;
    }
    imagesavealpha($mini, true);
    $destinazione = CARTELLA_UPLOAD . PREFISSO_MINIATURA . $nome;
    return match ($tipo) {
        IMAGETYPE_PNG  => imagepng($mini, $destinazione),
        IMAGETYPE_WEBP => imagewebp($mini, $destinazione, 80),
        default        => imagejpeg($mini, $destinazione, 80),
    };
}

// File da mostrare nelle schede: la miniatura, oppure la foto originale se la miniatura non c'è.
function file_miniatura(string $nome): string
{
    return is_file(CARTELLA_UPLOAD . PREFISSO_MINIATURA . $nome) ? PREFISSO_MINIATURA . $nome : $nome;
}

// Testo libero diviso in paragrafi (una riga vuota separa due paragrafi).
function html_paragrafi(string $testo): string
{
    $paragrafi = preg_split('/\R\s*\R/u', trim($testo)) ?: [];
    return implode('', array_map(
        fn ($p) => componente('paragrafo', ['testo' => preg_replace('/\s*\R\s*/u', ' ', $p)]),
        $paragrafi
    ));
}

function elimina_foto(?string $nome): void
{
    if ($nome === null || $nome === '') {
        return;
    }
    // basename impedisce di uscire dalla cartella degli upload.
    foreach ([basename($nome), PREFISSO_MINIATURA . basename($nome)] as $file) {
        if (is_file(CARTELLA_UPLOAD . $file)) {
            unlink(CARTELLA_UPLOAD . $file);
        }
    }
}
