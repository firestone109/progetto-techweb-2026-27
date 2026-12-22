<?php
// Crea (senza id) o modifica (con id) un annuncio: dati della casa, date, servizi, animali e foto.

require_once __DIR__ . '/php/avvio.php';

$utente = richiedi_login();
$id_utente = (int) $utente['id'];
$id = intero_da_get('id');
$annuncio = null;
if ($id !== null) {
    $annuncio = annuncio_per_id($id);
    if ($annuncio === null) {
        errore_http(404);
    }
    if ((int) $annuncio['host_id'] !== $id_utente) {
        errore_http(403);
    }
}

// Con un soggiorno assegnato o iniziato le date restano quelle concordate.
$date_bloccate = $annuncio !== null && $annuncio['stato'] !== 'disponibile';
$domani = date('Y-m-d', strtotime('+1 day'));
$tipi = tipi_alloggio();
$servizi = servizi_tutti();
$miei_animali = animali_di_utente($id_utente);
$foto_esistenti = $id === null ? [] : annuncio_foto($id);
// Le foto già caricate hanno ciascuna la propria descrizione: questo campo riguarda solo quella da aggiungere.
$etichetta_foto_alt = $foto_esistenti === [] ? 'Descrizione della foto' : 'Descrizione della nuova foto';

$dati = [
    'titolo'      => $annuncio['titolo'] ?? '',
    'citta'       => $annuncio['citta'] ?? $utente['citta'],
    'tipo'        => isset($annuncio['tipo_alloggio_id']) ? (int) $annuncio['tipo_alloggio_id'] : null,
    'descrizione' => $annuncio['descrizione'] ?? '',
    'data_inizio' => $annuncio['data_inizio'] ?? '',
    'data_fine'   => $annuncio['data_fine'] ?? '',
    'foto_alt'    => '',
];
$scelti_servizi = $id === null ? [] : array_map('intval', array_column(annuncio_servizi($id), 'id'));
$scelti_animali = $id === null ? [] : array_map('intval', array_column(annuncio_animali($id), 'id'));
$testi_foto = array_column($foto_esistenti, 'alt', 'id');
$foto_rimuovi = [];
$errori = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifica_csrf();
    foreach (['titolo', 'citta', 'descrizione', 'foto_alt'] as $campo) {
        $dati[$campo] = testo_post($campo);
    }
    $dati['tipo'] = intero_da_post('tipo');
    // Si accettano solo valori tra quelli previsti: servizi esistenti e animali dell'utente.
    $scelti_servizi = array_values(array_intersect(interi_post('servizi'), array_map('intval', array_column($servizi, 'id'))));
    $scelti_animali = array_values(array_intersect(interi_post('animali'), array_map('intval', array_column($miei_animali, 'id'))));
    $foto_rimuovi = array_values(array_intersect(interi_post('foto_rimuovi'), array_map('intval', array_column($foto_esistenti, 'id'))));

    controlla_testo($errori, 'titolo', $dati['titolo'], 'Titolo', 5, 80);
    controlla_testo($errori, 'citta', $dati['citta'], 'Città', 2, 50);
    controlla_formato($errori, 'citta', $dati['citta'], 'Città', RE_NOME, MSG_NOME);
    controlla_scelta($errori, 'tipo', $dati['tipo'], array_map('intval', array_column($tipi, 'id')), 'Tipo di alloggio');
    controlla_testo($errori, 'descrizione', $dati['descrizione'], 'Descrizione', 20, 2000);

    if (!$date_bloccate) {
        $dati['data_inizio'] = testo_post('data_inizio');
        $dati['data_fine'] = testo_post('data_fine');
        $inizio = controlla_data($errori, 'data_inizio', $dati['data_inizio'], 'Data di inizio', $domani, 'la data deve essere successiva a oggi.');
        $fine = controlla_data($errori, 'data_fine', $dati['data_fine'], 'Data di fine', $domani, 'la data deve essere successiva a oggi.');
        if ($inizio !== null && $fine !== null) {
            if ($fine < $inizio) {
                $errori['data_fine'] = 'Data di fine: deve essere uguale o successiva alla data di inizio.';
            } elseif (notti($inizio, $fine) > 365) {
                $errori['data_fine'] = 'Data di fine: il soggiorno può durare al massimo un anno.';
            }
        }
    }

    $file = file_post('foto');
    if ($file !== null && ($errore = errore_foto($file)) !== null) {
        $errori['foto'] = $errore;
    }
    controlla_testo_alternativo($errori, 'foto_alt', $dati['foto_alt'], $file !== null, $etichetta_foto_alt);
    $testi_inviati = testi_post('foto_alt_esistenti');
    foreach (array_keys($testi_foto) as $i => $id_foto) {
        // La descrizione è una frase sola: gli a capo diventano spazi.
        $testi_foto[$id_foto] = preg_replace('/\s+/u', ' ', $testi_inviati[$id_foto] ?? $testi_foto[$id_foto]);
        if (!in_array($id_foto, $foto_rimuovi, true)) {
            controlla_testo($errori, 'foto_alt_' . $id_foto, $testi_foto[$id_foto], 'Descrizione della foto ' . ($i + 1), 5, 150);
        }
    }
    $numero_foto = count($foto_esistenti) - count($foto_rimuovi) + ($file !== null ? 1 : 0);
    if (!isset($errori['foto']) && $numero_foto < 1) {
        $errori['foto'] = 'Foto: aggiungi almeno una foto della casa.';
    } elseif (!isset($errori['foto']) && $numero_foto > MAX_FOTO_ANNUNCIO) {
        $errori['foto'] = 'Foto: puoi averne al massimo ' . MAX_FOTO_ANNUNCIO . ', rimuovine una prima di aggiungerne un\'altra.';
    }

    if ($errori === []) {
        $id = annuncio_salva($id, $id_utente, $dati, $scelti_servizi, $scelti_animali);
        foto_elimina($id, $foto_rimuovi);
        foto_descrivi($id, array_diff_key($testi_foto, array_flip($foto_rimuovi)));
        if ($file !== null) {
            foto_aggiungi($id, salva_foto($file, 'annuncio'), $dati['foto_alt']);
        }
        imposta_messaggio('successo', $annuncio === null ? 'Annuncio pubblicato.' : 'Modifiche salvate.');
        reindirizza('annuncio.php?id=' . $id);
    }
    if ($file !== null && !isset($errori['foto'])) {
        $errori['foto'] = 'Foto: correggi gli altri campi e seleziona di nuovo la foto.';
    }
}

$campi = ['titolo', 'citta', 'tipo', 'descrizione', 'data_inizio', 'data_fine', 'foto', 'foto_alt'];
$stato = stato_campi($campi, $errori);
$titolo_pagina = $annuncio === null ? 'Pubblica un annuncio' : 'Modifica l\'annuncio';

$html_date = $date_bloccate
    ? componente('date-bloccate', [], ['periodo' => html_periodo($annuncio['data_inizio'], $annuncio['data_fine'])])
    : componente('date-modificabili', [
        'data_inizio' => data_per_campo($dati['data_inizio']), 'data_fine' => data_per_campo($dati['data_fine']), 'domani' => $domani,
        'errore_data_inizio' => $stato['errore_data_inizio'], 'invalido_data_inizio' => $stato['invalido_data_inizio'],
        'errore_data_fine' => $stato['errore_data_fine'], 'invalido_data_fine' => $stato['invalido_data_fine'],
    ]);

$html_foto = $foto_esistenti === [] ? '' : componente('foto-esistenti', [], [
    'voci' => implode('', array_map(fn ($f, $i) => componente(
        in_array((int) $f['id'], $foto_rimuovi, true) ? 'foto-esistente-scelta' : 'foto-esistente',
        [
            'id' => $f['id'], 'file' => $f['file'], 'alt' => $f['alt'], 'numero' => $i + 1, 'testo' => $testi_foto[$f['id']],
            'errore' => $errori['foto_alt_' . $f['id']] ?? '', 'invalido' => isset($errori['foto_alt_' . $f['id']]) ? 'true' : 'false',
        ]
    ), $foto_esistenti, array_keys($foto_esistenti))),
]);

mostra_pagina([
    'titolo'      => titolo_form($titolo_pagina, $errori),
    'descrizione' => 'Pubblica o modifica il tuo annuncio: casa, periodo, servizi, animali e foto.',
    'keywords'    => 'pubblica annuncio, cerco pet sitter, house sitting',
    'indicizza'   => false,
    'attiva'      => 'area',
    'briciole'    => [['Area personale', 'area-personale.php'], [$titolo_pagina, null]],
    'ricerca'     => false,
    'contenuto'   => compila('pages/annuncio-modifica.html', [
        'titolo_pagina'  => $titolo_pagina,
        'azione'         => $id === null ? 'annuncio-modifica.php' : 'annuncio-modifica.php?id=' . $id,
        'annulla'        => $id === null ? 'area-personale.php' : 'annuncio.php?id=' . $id,
        'csrf'           => token_csrf(),
        'titolo'         => $dati['titolo'],
        'citta'          => $dati['citta'],
        'descrizione'    => $dati['descrizione'],
        'foto_alt'       => $dati['foto_alt'],
        'foto_richiesta' => $foto_esistenti === [] ? 'si' : 'no',
        'legenda_foto'   => $foto_esistenti === [] ? 'Foto' : 'Aggiungi una foto',
        'etichetta_foto' => $foto_esistenti === [] ? 'Foto della casa (obbligatoria)' : 'Nuova foto (facoltativa)',
        'etichetta_foto_alt' => $etichetta_foto_alt,
        'testo_invio'    => $annuncio === null ? 'Pubblica l\'annuncio' : 'Salva le modifiche',
    ] + $stato, [
        'riepilogo'       => riepilogo_errori($errori),
        'opzioni_tipo'    => html_opzioni($tipi, $dati['tipo']),
        'date'            => $html_date,
        'caselle_servizi' => html_caselle($servizi, $scelti_servizi, 'servizi', 'servizio'),
        'caselle_animali' => $miei_animali === [] ? componente('nessun-animale') : componente('caselle-elenco', [], [
            'voci' => html_caselle(array_map(fn ($a) => ['id' => $a['id'], 'nome' => $a['nome'] . ' (' . mb_strtolower($a['specie']) . ')'], $miei_animali),
                $scelti_animali, 'animali', 'animale'),
        ]),
        'foto_esistenti'  => $html_foto,
    ]),
]);
