<?php
// View: carica i template HTML di src/html e sostituisce i segnaposto {{chiave}}.
// Il PHP non contiene markup: ogni frammento ripetuto è un componente in html/template/componenti.

const CARTELLA_HTML = __DIR__ . '/../html/';
const NOME_SITO = 'Home Pals';
// Oltre questa lunghezza i motori di ricerca tagliano il title.
const MAX_TITLE = 55;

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
        ['annunci', 'annunci.php', 'Annunci', 'it'],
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

// Voci del piè di pagina: [url => etichetta]. La pagina corrente non è un link (niente link circolari).
function voci_piede(array $voci): string
{
    $corrente = $_GET === [] ? basename($_SERVER['SCRIPT_NAME']) : '';
    $html = '';
    foreach ($voci as $url => $etichetta) {
        $testo = ['url' => $url, 'etichetta' => $etichetta, 'lingua' => 'it'];
        $html .= componente($url === $corrente ? 'voce-menu-corrente' : 'voce-menu', $testo);
    }
    return $html;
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
    return $html;
}

// Con un indirizzo inesistente in una sottocartella i collegamenti relativi devono risalire ("../").
function risali(string $html): string
{
    $richiesto = explode('?', $_SERVER['REQUEST_URI'])[0];
    $livelli = substr_count($richiesto, '/') - substr_count($_SERVER['SCRIPT_NAME'], '/');
    return $livelli <= 0 ? $html
        : preg_replace('/ (href|src|action)="(?!#|[a-z]+:)/', '$0' . str_repeat('../', $livelli), $html);
}

// Indirizzo completo se in config.php c'è quello del sito, altrimenti relativo. L'indirizzo non si ricava
// dalla richiesta, perché l'intestazione Host la sceglie chi la invia e può essere falsa.
function url_canonico(string $pagina): string
{
    $sito = rtrim(configurazione()['url_sito'] ?? '', '/');
    return $sito === '' ? $pagina : $sito . '/' . $pagina;
}

// Riga che compare solo su carta. Serve l'indirizzo completo: senza url_sito in config.php non si scrive.
function indirizzo_stampa(): string
{
    if ((configurazione()['url_sito'] ?? '') === '') {
        return '';
    }
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $pagina = basename($_SERVER['SCRIPT_NAME']) . ($query === '' ? '' : '?' . $query);
    return componente('indirizzo-stampa', ['url' => url_canonico($pagina)]);
}

/**
 * Stampa la pagina completa e termina lo script.
 * Chiavi di $p: titolo, descrizione, keywords, contenuto (html), attiva (voce di menu),
 * briciole (array), indicizza (bool, default true), home (bool), canonico (URL relativo, se la pagina ha più indirizzi),
 * ricerca (bool, default true: campo di ricerca in alto), inesistente (bool: pagina 404).
 */
function mostra_pagina(array $p): never
{
    $home = $p['home'] ?? false;
    // Il nome del sito chiude il title solo se resta entro la lunghezza massima: la parola chiave viene prima.
    $titolo = $p['titolo'] . ' - ' . NOME_SITO;
    if (mb_strlen($titolo) > MAX_TITLE) {
        $titolo = $p['titolo'];
    }
    $logo = $home ? componente('logo') : componente('logo-link');

    $messaggio = prendi_messaggio();
    $html_messaggio = $messaggio === null ? '' : componente('messaggio', $messaggio);

    // La home ha già la ricerca in primo piano e non ha il percorso.
    $html_barra = $home ? '' : componente('barra', [], [
        'briciole' => briciole($p['briciole'] ?? [[$p['titolo'], null]]),
        'ricerca'  => ($p['ricerca'] ?? true) ? componente('ricerca') : '',
    ]);

    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');

    $html = compila('template/pagina.html', [
        'titolo'       => $titolo,
        'descrizione'  => $p['descrizione'],
        // Il nome del sito è la prima parola chiave di ogni pagina.
        'keywords'     => NOME_SITO . ($p['keywords'] === '' ? '' : ', ' . $p['keywords']),
        'robots'       => ($p['indicizza'] ?? true) ? 'index, follow' : 'noindex, nofollow',
        'anno'         => date('Y'),
    ], [
        'canonico'  => isset($p['canonico']) ? componente('canonico', ['url' => url_canonico($p['canonico'])]) : '',
        'logo'      => $logo,
        'menu'      => menu_principale($p['attiva'] ?? null),
        'barra'     => $html_barra,
        'messaggio' => $html_messaggio,
        'contenuto' => $p['contenuto'],
        'indirizzo_stampa' => ($p['inesistente'] ?? false) ? '' : indirizzo_stampa(),
        'piede_esplora' => voci_piede(['annunci.php' => 'Annunci', 'come-funziona.php' => 'Come funziona']),
        'piede_account' => voci_piede([
            url_riservato('area-personale.php')    => 'Area personale',
            url_riservato('annuncio-modifica.php') => "Pubblica un annuncio",
        ]),
        'piede_informazioni' => voci_piede(['accessibilita.php' => 'Accessibilità', 'crediti.php' => 'Crediti delle immagini']),
    ]);
    echo ($p['inesistente'] ?? false) ? risali($html) : $html;
    exit;
}
