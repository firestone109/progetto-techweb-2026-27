<?php
// View: carica i template HTML di src/html e sostituisce i segnaposto {{chiave}}.
// Il PHP non contiene markup: ogni frammento ripetuto è un componente in html/template/componenti.

const CARTELLA_HTML = __DIR__ . '/../html/';
const NOME_SITO = 'Home Pals';

function e(mixed $valore): string
{
    return htmlspecialchars((string) $valore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function leggi_template(string $nome): string
{
    static $cache = [];
    if (!isset($cache[$nome])) {
        $contenuto = file_get_contents(CARTELLA_HTML . $nome);
        if ($contenuto === false) {
            throw new RuntimeException('Template mancante: ' . $nome);
        }
        $cache[$nome] = $contenuto;
    }
    return $cache[$nome];
}

// $testo contiene valori da mostrare come testo (passano da htmlspecialchars),
// $html frammenti già prodotti da altri template. Ogni segnaposto deve avere un valore.
function compila(string $nome, array $testo = [], array $html = []): string
{
    $template = leggi_template($nome);
    preg_match_all('/\{\{([a-z0-9_]+)\}\}/', $template, $trovati);
    foreach (array_unique($trovati[1]) as $chiave) {
        if (!array_key_exists($chiave, $testo) && !array_key_exists($chiave, $html)) {
            throw new LogicException("Segnaposto {{{$chiave}}} senza valore in $nome");
        }
    }
    $sostituzioni = [];
    foreach ($testo as $chiave => $valore) {
        $sostituzioni['{{' . $chiave . '}}'] = e($valore);
    }
    foreach ($html as $chiave => $valore) {
        $sostituzioni['{{' . $chiave . '}}'] = $valore;
    }
    // strtr non rianalizza i valori inseriti: un {{...}} scritto da un utente resta testo.
    return strtr($template, $sostituzioni);
}

// Compila lo stesso componente per ogni elemento e concatena i risultati.
function compila_elenco(string $nome, array $elementi, callable $valori): string
{
    $risultato = '';
    foreach ($elementi as $elemento) {
        [$testo, $html] = array_pad($valori($elemento), 2, []);
        $risultato .= compila($nome, $testo, $html);
    }
    return $risultato;
}

function componente(string $nome, array $testo = [], array $html = []): string
{
    return compila('template/componenti/' . $nome . '.html', $testo, $html);
}

function menu_principale(?string $attiva): string
{
    $utente = utente_corrente();
    $voci = [
        ['home', 'index.php', 'Home', 'en'],
        ['annunci', 'annunci.php', 'Inserzioni', 'it'],
        ['come', 'come-funziona.php', 'Come funziona', 'it'],
    ];
    $account = [];
    if ($utente === null) {
        $account[] = ['accedi', 'accedi.php', 'Accedi', 'it'];
        $account[] = ['registrati', 'registrati.php', 'Registrati', 'it', 'cta'];
    } else {
        $account[] = ['area', 'area-personale.php', 'Area personale', 'it'];
        if ($utente['ruolo'] === 'admin') {
            $account[] = ['admin', 'admin.php', 'Amministrazione', 'it'];
        }
    }

    $crea = function (array $voce) use ($attiva): string {
        $testo = ['url' => $voce[1], 'etichetta' => $voce[2], 'lingua' => $voce[3]];
        if ($voce[0] === $attiva) {
            return componente('voce-menu-corrente', $testo);
        }
        return componente(isset($voce[4]) ? 'voce-menu-cta' : 'voce-menu', $testo);
    };

    $html_account = implode('', array_map($crea, $account));
    if ($utente !== null) {
        $html_account .= componente('voce-menu-esci', ['csrf' => token_csrf()]);
    }
    return componente('menu', [], [
        'voci' => implode('', array_map($crea, $voci)),
        'voci_account' => $html_account,
    ]);
}

// $briciole: elenco di [etichetta, url] dopo "Home"; l'ultima è la pagina corrente (url null).
function briciole(array $briciole): string
{
    $percorso = [['Home', 'index.php', 'en']];
    foreach ($briciole as $b) {
        $percorso[] = [$b[0], $b[1] ?? null, 'it'];
    }
    $html = '';
    foreach ($percorso as $i => $b) {
        $ultima = $i === count($percorso) - 1;
        $testo = ['etichetta' => $b[0], 'lingua' => $b[2]];
        if ($ultima || $b[1] === null) {
            $html .= componente('briciola-corrente', $testo);
        } else {
            $html .= componente('briciola', $testo + ['url' => $b[1]]);
        }
    }
    return componente('briciole', [], ['voci' => $html]);
}

/**
 * Stampa la pagina completa e termina lo script.
 * Chiavi di $p: titolo, descrizione, keywords, contenuto (html), attiva (voce di menu),
 * briciole (array), indicizza (bool, default true), home (bool).
 */
function mostra_pagina(array $p): never
{
    $home = $p['home'] ?? false;
    $titolo = $home ? $p['titolo'] : $p['titolo'] . ' | ' . NOME_SITO;
    $logo = $home ? componente('logo') : componente('logo-link');

    $messaggio = prendi_messaggio();
    $html_messaggio = $messaggio === null ? '' : componente('messaggio', $messaggio);

    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');

    echo compila('template/pagina.html', [
        'titolo'      => $titolo,
        'descrizione' => $p['descrizione'],
        // Il nome del sito è la prima parola chiave di ogni pagina.
        'keywords'    => NOME_SITO . ($p['keywords'] === '' ? '' : ', ' . $p['keywords']),
        'robots'      => ($p['indicizza'] ?? true) ? 'index, follow' : 'noindex, nofollow',
        'anno'        => date('Y'),
    ], [
        'logo'      => $logo,
        'menu'      => menu_principale($p['attiva'] ?? null),
        'briciole'  => $home ? '' : briciole($p['briciole'] ?? [[$p['titolo'], null]]),
        'messaggio' => $html_messaggio,
        'contenuto' => $p['contenuto'],
    ]);
    exit;
}
