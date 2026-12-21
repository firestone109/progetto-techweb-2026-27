<?php
// View: frammenti ricorrenti composti a partire dai componenti HTML.

const TESTI_STATO_ANNUNCIO = [
    'disponibile' => 'Disponibile',
    'assegnata'   => 'Assegnato',
    'chiusa'      => 'Non più prenotabile',
    'conclusa'    => 'Concluso',
];

function html_stato(string $classe, string $testo): string
{
    return componente('stato', ['classe' => $classe, 'testo' => $testo]);
}

function html_foto_card(?string $file, ?string $alt, bool $subito = false): string
{
    return $file === null ? componente('foto-assente') : componente('foto-card', [
        'file' => file_miniatura($file), 'alt' => $alt ?? '', 'caricamento' => $subito ? 'eager' : 'lazy',
    ]);
}

function html_card_annunci(array $annunci, bool $mostra_stato = false): string
{
    $animali = riepilogo_animali(array_map(fn ($a) => (int) $a['id'], $annunci));
    $posizione = 0;
    return compila_elenco('template/componenti/card-annuncio.html', $annunci, function (array $a) use ($animali, $mostra_stato, &$posizione): array {
        $chip = compila_elenco('template/componenti/chip.html', $animali[$a['id']] ?? ['Nessun animale'],
            fn (string $t) => [['testo' => $t]]);
        return [[
            'id'     => $a['id'],
            'titolo' => $a['titolo'],
            'citta'  => $a['citta'],
            'tipo'   => $a['tipo'],
            'notti'  => testo_notti($a['data_inizio'], $a['data_fine']),
        ], [
            // Solo la prima foto si carica subito: con più foto insieme la principale arriva più tardi.
            'immagine' => html_foto_card($a['foto'], $a['foto_alt'], $posizione++ === 0),
            'stato'    => $mostra_stato ? html_stato($a['stato'], TESTI_STATO_ANNUNCIO[$a['stato']]) : '',
            'periodo'  => html_periodo($a['data_inizio'], $a['data_fine']),
            'animali'  => $chip,
        ]];
    });
}

// Collegamenti alle pagine delle città e delle specie con annunci disponibili.
function html_esplora(array $citta, array $specie): string
{
    return $citta === [] ? '' : componente('esplora', [], [
        'citta'  => compila_elenco('template/componenti/voce-citta.html', $citta, fn (string $c) => [['url' => urlencode($c), 'citta' => $c]]),
        'specie' => compila_elenco('template/componenti/voce-specie.html', $specie, function (array $s): array {
            [$sitter, $dettaglio] = sitter_per_specie($s['nome']);
            return [['id' => $s['id'], 'sitter' => $sitter, 'dettaglio' => $dettaglio]];
        }),
    ]);
}

// Opzioni di una select; $scelto è il valore da preselezionare.
function html_opzioni(array $righe, ?int $scelto): string
{
    return implode('', array_map(
        fn ($r) => componente((int) $r['id'] === $scelto ? 'opzione-scelta' : 'opzione', [
            'valore' => $r['id'], 'etichetta' => $r['nome'],
        ]),
        $righe
    ));
}

// Caselle di spunta; $scelti contiene i valori già selezionati.
function html_caselle(array $righe, array $scelti, string $nome, string $prefisso): string
{
    return implode('', array_map(
        fn ($r) => componente(in_array((int) $r['id'], $scelti, true) ? 'casella-scelta' : 'casella', [
            'id' => $prefisso . '-' . $r['id'], 'nome' => $nome . '[]', 'valore' => $r['id'], 'etichetta' => $r['nome'],
        ]),
        $righe
    ));
}

// Navigazione tra le pagine dei risultati; $query sono i filtri da conservare nei link.
function html_paginazione(int $pagina, int $pagine, array $query): string
{
    if ($pagine <= 1) {
        return '';
    }
    $url = fn (int $n) => 'annunci.php?' . http_build_query($query + ['pagina' => $n]);
    $voci = '';
    if ($pagina > 1) {
        $voci .= componente('pagina-link', ['url' => $url($pagina - 1), 'etichetta' => 'Precedente']);
    }
    for ($n = 1; $n <= $pagine; $n++) {
        $voci .= $n === $pagina
            ? componente('pagina-corrente', ['numero' => $n])
            : componente('pagina-numero', ['url' => $url($n), 'numero' => $n]);
    }
    if ($pagina < $pagine) {
        $voci .= componente('pagina-link', ['url' => $url($pagina + 1), 'etichetta' => 'Successiva']);
    }
    return componente('paginazione', ['pagina' => $pagina, 'totale' => $pagine], ['voci' => $voci]);
}

function html_foto_profilo(array $utente): string
{
    if (empty($utente['foto'])) {
        return componente('avatar', ['iniziale' => mb_strtoupper(mb_substr($utente['nome'], 0, 1))]);
    }
    return componente('foto-profilo', ['file' => file_miniatura($utente['foto']), 'alt' => 'Foto profilo di ' . $utente['nome']]);
}

// Elenco di recensioni ricevute da $nome nel $ruolo di "host" o "pet sitter".
function html_recensioni(array $recensioni, string $nome, string $ruolo): string
{
    if ($recensioni === []) {
        return componente('recensioni-vuote', ['nome' => $nome, 'ruolo' => $ruolo]);
    }
    return componente('recensioni', [], [
        'voci' => compila_elenco('template/componenti/recensione.html', $recensioni, fn ($r) => [[
            'autore_id'   => $r['autore_id'],
            'autore_nome' => $r['autore_nome'],
            'voto'        => $r['voto'],
            'testo'       => $r['testo'],
            'annuncio_id' => $r['annuncio_id'],
            'titolo'      => $r['titolo'],
        ], [
            'data' => html_data($r['creata_il']),
        ]]),
    ]);
}

// Suggerimenti per un campo di testo (datalist).
function html_opzioni_datalist(array $valori): string
{
    return implode('', array_map(fn ($v) => componente('opzione-datalist', ['valore' => $v]), $valori));
}

// "Gatto, Europeo, 6 anni": specie e dettagli facoltativi in una riga.
function testo_dettagli_animale(array $a): string
{
    $parti = [$a['specie']];
    if (!empty($a['razza'])) {
        $parti[] = $a['razza'];
    }
    if ($a['eta'] !== null) {
        $parti[] = (int) $a['eta'] === 1 ? '1 anno' : $a['eta'] . ' anni';
    }
    return implode(', ', $parti);
}

function html_card_animali(array $animali, string $vuoto): string
{
    if ($animali === []) {
        return componente('elenco-vuoto', ['testo' => $vuoto]);
    }
    return componente('griglia-card', [], [
        'voci' => compila_elenco('template/componenti/card-animale.html', $animali, fn ($a) => [[
            'id' => $a['id'], 'nome' => $a['nome'], 'dettagli' => testo_dettagli_animale($a),
        ], [
            'immagine' => html_foto_card($a['foto'], $a['foto_alt']),
        ]]),
    ]);
}

// Celle "Azioni" delle tabelle: elenco di pulsanti, oppure "Nessuna".
function azioni(array $voci): string
{
    $voci = array_filter($voci);
    return $voci === [] ? 'Nessuna' : componente('azioni-elenco', [], ['voci' => implode('', $voci)]);
}

// $contesto è letto solo dagli screen reader: "Modifica" diventa "Modifica Luna".
function link_azione(string $url, string $etichetta, string $classe, string $contesto): string
{
    return componente('azione-link-contesto', ['url' => $url, 'etichetta' => $etichetta, 'classe' => $classe, 'contesto' => $contesto]);
}

function azione_prenotazione(string $csrf, array $p, string $azione, string $etichetta, string $classe, string $contesto): string
{
    return componente('azione-form', [
        'csrf' => $csrf, 'id' => $p['id'], 'azione' => $azione, 'etichetta' => $etichetta,
        'classe' => $classe, 'contesto' => $contesto,
    ]);
}

function tabella_o_vuoto(array $righe, string $tabella, string $riga, callable $valori, string $vuoto): string
{
    if ($righe === []) {
        return componente('elenco-vuoto', ['testo' => $vuoto]);
    }
    return componente($tabella, [], ['righe' => compila_elenco('template/componenti/' . $riga . '.html', $righe, $valori)]);
}
