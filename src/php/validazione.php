<?php
// Validazione lato server. Le regole e i messaggi sono gli stessi dei campi nei template
// (required, minlength, maxlength, pattern, data-msg-*), che js/script.js legge nel browser.
// Il server rifà sempre tutti i controlli: il JavaScript si può disattivare o aggirare.

// Lettere di qualunque alfabeto, spazi, apostrofi, punto e trattino ("Françoise", "D'Amico").
const RE_NOME = '/^[\p{L}\p{M}][\p{L}\p{M} \'’.\-]*$/u';
const MSG_NOME = 'usa solo lettere, spazi, apostrofi e trattini.';
const RE_USERNAME = '/^[A-Za-z0-9._\-]+$/';
const MSG_USERNAME = 'usa solo lettere senza accenti, cifre, punto, trattino e trattino basso.';
const RE_PASSWORD = '/^(?=.*\p{L})(?=.*\d).+$/u';
const MSG_PASSWORD = 'deve contenere almeno una lettera e una cifra.';

// Ogni funzione aggiunge a $errori al massimo un messaggio per campo.
function controlla_testo(array &$errori, string $campo, string $valore, string $etichetta,
                         int $min, int $max, bool $obbligatorio = true): void
{
    $lunghezza = mb_strlen($valore);
    if ($lunghezza === 0) {
        if ($obbligatorio) {
            $errori[$campo] = "Compila il campo $etichetta.";
        }
    } elseif ($lunghezza < $min || $lunghezza > $max) {
        $errori[$campo] = $etichetta . ': scrivi ' . ($min > 0 ? "da $min a $max" : "al massimo $max") . ' caratteri.';
    }
}

function controlla_formato(array &$errori, string $campo, string $valore, string $etichetta,
                           string $regex, string $messaggio): void
{
    if (!isset($errori[$campo]) && $valore !== '' && !preg_match($regex, $valore)) {
        $errori[$campo] = "$etichetta: $messaggio";
    }
}

function controlla_email(array &$errori, string $campo, string $valore, string $etichetta): void
{
    controlla_testo($errori, $campo, $valore, $etichetta, 6, 254);
    if (!isset($errori[$campo]) && filter_var($valore, FILTER_VALIDATE_EMAIL) === false) {
        $errori[$campo] = "$etichetta: inserisci un indirizzo valido, per esempio nome@esempio.it.";
    }
}

// Restituisce la data in formato AAAA-MM-GG se valida, altrimenti null.
function controlla_data(array &$errori, string $campo, string $valore, string $etichetta,
                        ?string $minima = null, ?string $msg_minima = null): ?string
{
    if ($valore === '') {
        $errori[$campo] = "Compila il campo $etichetta.";
        return null;
    }
    $data = DateTime::createFromFormat('!Y-m-d', $valore);
    if ($data === false || $data->format('Y-m-d') !== $valore) {
        $errori[$campo] = "$etichetta: inserisci una data valida.";
        return null;
    }
    if ($minima !== null && $valore < $minima) {
        $errori[$campo] = "$etichetta: $msg_minima";
        return null;
    }
    return $valore;
}

// Valore da ripresentare in un campo type="date": una data non valida lo renderebbe HTML non valido.
function data_per_campo(string $valore): string
{
    $data = DateTime::createFromFormat('!Y-m-d', $valore);
    return $data !== false && $data->format('Y-m-d') === $valore ? $valore : '';
}

function controlla_intero(array &$errori, string $campo, string $valore, string $etichetta,
                          int $min, int $max, bool $obbligatorio = true): ?int
{
    if ($valore === '') {
        if ($obbligatorio) {
            $errori[$campo] = "Compila il campo $etichetta.";
        }
        return null;
    }
    $numero = filter_var($valore, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($numero === false) {
        $errori[$campo] = "$etichetta: inserisci un numero intero da $min a $max.";
        return null;
    }
    return $numero;
}

// Scelta da un elenco chiuso (select o radio): il valore deve essere tra quelli previsti.
function controlla_scelta(array &$errori, string $campo, ?int $valore, array $validi, string $etichetta): void
{
    if ($valore === null || !in_array($valore, $validi, true)) {
        $errori[$campo] = "Scegli un'opzione per il campo $etichetta.";
    }
}

function controlla_password(array &$errori, string $campo, string $valore, string $etichetta): void
{
    controlla_testo($errori, $campo, $valore, $etichetta, 8, 72);
    controlla_formato($errori, $campo, $valore, $etichetta, RE_PASSWORD, MSG_PASSWORD);
}

function controlla_testo_alternativo(array &$errori, string $campo, string $valore, bool $c_e_foto,
                                     string $etichetta = 'Descrizione della foto'): void
{
    if ($c_e_foto) {
        controlla_testo($errori, $campo, $valore, $etichetta, 5, 150);
    } elseif ($valore !== '') {
        controlla_testo($errori, $campo, $valore, $etichetta, 5, 150, false);
    }
}

/**
 * Segnaposto per il template di un form: per ogni campo il messaggio di errore
 * (errore_x) e il valore di aria-invalid (invalido_x).
 */
function stato_campi(array $campi, array $errori): array
{
    $stato = [];
    foreach ($campi as $campo) {
        $stato['errore_' . $campo] = $errori[$campo] ?? '';
        $stato['invalido_' . $campo] = isset($errori[$campo]) ? 'true' : 'false';
    }
    return $stato;
}

// Riepilogo in cima al form, con un link a ogni campo da correggere.
function riepilogo_errori(array $errori): string
{
    if ($errori === []) {
        return '';
    }
    $voci = '';
    foreach ($errori as $campo => $messaggio) {
        $voci .= componente('voce-errore', ['campo' => $campo, 'messaggio' => $messaggio]);
    }
    $titolo = count($errori) === 1 ? 'C\'è un campo da correggere:' : 'Ci sono ' . count($errori) . ' campi da correggere:';
    return componente('riepilogo-errori', ['titolo' => $titolo], ['voci' => $voci]);
}

// Titolo della pagina con il prefisso "Errore" quando il form va corretto.
function titolo_form(string $titolo, array $errori): string
{
    return $errori === [] ? $titolo : 'Errore: ' . $titolo;
}
