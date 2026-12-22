<?php
// Model: annunci, foto e tabelle di riferimento.

const ANNUNCI_PER_PAGINA = 9;
const MAX_FOTO_ANNUNCIO = 6;

// Lo stato non è salvato: si ricava da date e prenotazioni confermate.
const SQL_STATO_ANNUNCIO = "CASE
    WHEN a.data_fine < CURDATE() THEN 'conclusa'
    WHEN EXISTS (SELECT 1 FROM prenotazione p WHERE p.annuncio_id = a.id AND p.stato = 'confermata') THEN 'assegnata'
    WHEN a.data_inizio <= CURDATE() THEN 'chiusa'
    ELSE 'disponibile' END";

// Condizione degli annunci che accettano ancora richieste.
const SQL_DISPONIBILE = "a.data_inizio > CURDATE()
    AND NOT EXISTS (SELECT 1 FROM prenotazione p WHERE p.annuncio_id = a.id AND p.stato = 'confermata')";

// Plurale delle specie, per i testi delle pagine per animale.
const SPECIE_PLURALE = [
    'Cane' => 'cani', 'Gatto' => 'gatti', 'Coniglio' => 'conigli', 'Uccello' => 'uccelli', 'Pesce' => 'pesci',
    'Rettile' => 'rettili', 'Cavallo' => 'cavalli', 'Animale da cortile' => 'animali da cortile',
];

const SQL_FOTO_PRINCIPALE = '(SELECT f.file FROM foto_annuncio f WHERE f.annuncio_id = a.id ORDER BY f.ordine, f.id LIMIT 1) AS foto,
    (SELECT f.alt FROM foto_annuncio f WHERE f.annuncio_id = a.id ORDER BY f.ordine, f.id LIMIT 1) AS foto_alt';

const SQL_CAMPI_CARD = 'a.id, a.titolo, a.citta, a.data_inizio, a.data_fine, a.host_id, t.nome AS tipo, '
    . SQL_FOTO_PRINCIPALE . ', ' . SQL_STATO_ANNUNCIO . ' AS stato';

function tipi_alloggio(): array
{
    return db_righe('SELECT id, nome FROM tipo_alloggio ORDER BY nome');
}

function servizi_tutti(): array
{
    return db_righe('SELECT id, nome FROM servizio ORDER BY nome');
}

function specie_tutte(): array
{
    return db_righe('SELECT id, nome FROM specie ORDER BY nome');
}

function citta_con_annunci(): array
{
    return array_column(db_righe('SELECT DISTINCT citta FROM annuncio ORDER BY citta'), 'citta');
}

// Città e specie con almeno un annuncio disponibile: le pagine da collegare alla home.
function citta_disponibili(int $quante): array
{
    return array_column(db_righe(
        'SELECT a.citta FROM annuncio a WHERE ' . SQL_DISPONIBILE . ' GROUP BY a.citta ORDER BY COUNT(*) DESC, a.citta LIMIT ?',
        'i', [$quante]
    ), 'citta');
}

function specie_disponibili(): array
{
    return db_righe(
        'SELECT s.id, s.nome FROM specie s WHERE EXISTS (SELECT 1 FROM annuncio a
            JOIN annuncio_animale aa ON aa.annuncio_id = a.id JOIN animale an ON an.id = aa.animale_id
            WHERE an.specie_id = s.id AND ' . SQL_DISPONIBILE . ') ORDER BY s.nome'
    );
}

// Nome della città come è scritto negli annunci ("bologna" diventa "Bologna"), oppure null se non compare.
function citta_esatta(string $citta): ?string
{
    foreach (citta_con_annunci() as $nota) {
        if (mb_strtolower($nota) === mb_strtolower($citta)) {
            return $nota;
        }
    }
    return null;
}

// Come le persone cercano chi accudisce una specie: [termine inglese, resto del nome].
function sitter_per_specie(string $specie): array
{
    return match ($specie) {
        'Cane'  => ['dog sitter', ''],
        'Gatto' => ['cat sitter', ''],
        default => ['pet sitter', ' di ' . (SPECIE_PLURALE[$specie] ?? mb_strtolower($specie))],
    };
}

/**
 * Ricerca a faccette. $filtri: citta, dal, al, specie (id), tipo (id).
 * Mostra solo gli annunci ancora prenotabili. Restituisce [righe, totale].
 */
function annunci_cerca(array $filtri, int $pagina): array
{
    $where = [SQL_DISPONIBILE];
    $tipi = '';
    $parametri = [];
    if ($filtri['citta'] !== '') {
        $where[] = 'a.citta LIKE ?';
        $tipi .= 's';
        $parametri[] = '%' . addcslashes($filtri['citta'], '%_\\') . '%';
    }
    if ($filtri['dal'] !== null) {
        $where[] = 'a.data_inizio >= ?';
        $tipi .= 's';
        $parametri[] = $filtri['dal'];
    }
    if ($filtri['al'] !== null) {
        $where[] = 'a.data_fine <= ?';
        $tipi .= 's';
        $parametri[] = $filtri['al'];
    }
    if ($filtri['specie'] !== null) {
        $where[] = 'EXISTS (SELECT 1 FROM annuncio_animale aa JOIN animale an ON an.id = aa.animale_id
                    WHERE aa.annuncio_id = a.id AND an.specie_id = ?)';
        $tipi .= 'i';
        $parametri[] = $filtri['specie'];
    }
    if ($filtri['tipo'] !== null) {
        $where[] = 'a.tipo_alloggio_id = ?';
        $tipi .= 'i';
        $parametri[] = $filtri['tipo'];
    }
    $condizioni = implode(' AND ', $where);

    $totale = (int) db_valore("SELECT COUNT(*) FROM annuncio a WHERE $condizioni", $tipi, $parametri);
    $righe = db_righe(
        'SELECT ' . SQL_CAMPI_CARD . " FROM annuncio a JOIN tipo_alloggio t ON t.id = a.tipo_alloggio_id
         WHERE $condizioni ORDER BY a.data_inizio, a.id LIMIT ? OFFSET ?",
        $tipi . 'ii',
        [...$parametri, ANNUNCI_PER_PAGINA, ($pagina - 1) * ANNUNCI_PER_PAGINA]
    );
    return [$righe, $totale];
}

function annunci_recenti(int $quanti): array
{
    return db_righe(
        'SELECT ' . SQL_CAMPI_CARD . " FROM annuncio a JOIN tipo_alloggio t ON t.id = a.tipo_alloggio_id
         WHERE " . SQL_DISPONIBILE . ' ORDER BY a.creato_il DESC LIMIT ?',
        'i', [$quanti]
    );
}

function annunci_di_utente(int $host_id, bool $solo_aperti = false): array
{
    $filtro = $solo_aperti ? 'AND a.data_fine >= CURDATE()' : '';
    return db_righe(
        'SELECT ' . SQL_CAMPI_CARD . ",
            (SELECT COUNT(*) FROM prenotazione p WHERE p.annuncio_id = a.id AND p.stato = 'in_attesa') AS richieste
         FROM annuncio a JOIN tipo_alloggio t ON t.id = a.tipo_alloggio_id
         WHERE a.host_id = ? $filtro ORDER BY a.data_inizio DESC",
        'i', [$host_id]
    );
}

function annunci_tutti(): array
{
    return db_righe(
        'SELECT ' . SQL_CAMPI_CARD . ', u.nome AS host_nome FROM annuncio a
         JOIN tipo_alloggio t ON t.id = a.tipo_alloggio_id JOIN utente u ON u.id = a.host_id
         ORDER BY a.creato_il DESC'
    );
}

function annuncio_per_id(int $id): ?array
{
    return db_riga(
        'SELECT a.*, t.nome AS tipo, u.nome AS host_nome, u.citta AS host_citta, u.foto AS host_foto, '
        . SQL_STATO_ANNUNCIO . ' AS stato,
            EXISTS (SELECT 1 FROM prenotazione p WHERE p.annuncio_id = a.id AND p.stato = \'confermata\') AS assegnato
         FROM annuncio a JOIN tipo_alloggio t ON t.id = a.tipo_alloggio_id JOIN utente u ON u.id = a.host_id
         WHERE a.id = ?',
        'i', [$id]
    );
}

function annuncio_servizi(int $id): array
{
    return db_righe(
        'SELECT s.id, s.nome FROM annuncio_servizio x JOIN servizio s ON s.id = x.servizio_id
         WHERE x.annuncio_id = ? ORDER BY s.nome',
        'i', [$id]
    );
}

function annuncio_animali(int $id): array
{
    return db_righe(
        'SELECT an.id, an.nome, an.razza, an.eta, an.foto, an.foto_alt, s.nome AS specie
         FROM annuncio_animale x JOIN animale an ON an.id = x.animale_id JOIN specie s ON s.id = an.specie_id
         WHERE x.annuncio_id = ? ORDER BY an.nome',
        'i', [$id]
    );
}

function annuncio_foto(int $id): array
{
    return db_righe('SELECT id, file, alt FROM foto_annuncio WHERE annuncio_id = ? ORDER BY ordine, id', 'i', [$id]);
}

// Riepilogo degli animali per le card: [annuncio_id => ['2 cani', '1 gatto']].
function riepilogo_animali(array $ids): array
{
    if ($ids === []) {
        return [];
    }
    $segnaposto = implode(', ', array_fill(0, count($ids), '?'));
    $righe = db_righe(
        "SELECT x.annuncio_id, s.nome, COUNT(*) AS quanti
         FROM annuncio_animale x JOIN animale an ON an.id = x.animale_id JOIN specie s ON s.id = an.specie_id
         WHERE x.annuncio_id IN ($segnaposto) GROUP BY x.annuncio_id, s.id, s.nome ORDER BY s.nome",
        str_repeat('i', count($ids)), $ids
    );
    $riepilogo = [];
    foreach ($righe as $r) {
        $riepilogo[$r['annuncio_id']][] = testo_quantita_specie((int) $r['quanti'], $r['nome']);
    }
    return $riepilogo;
}

function testo_quantita_specie(int $quanti, string $specie): string
{
    $nome = $quanti === 1 ? mb_strtolower($specie) : (SPECIE_PLURALE[$specie] ?? mb_strtolower($specie));
    return $quanti . ' ' . $nome;
}

// Crea o aggiorna un annuncio con servizi e animali; restituisce l'id.
function annuncio_salva(?int $id, int $host_id, array $d, array $servizi, array $animali): int
{
    return db_transazione(function () use ($id, $host_id, $d, $servizi, $animali): int {
        if ($id === null) {
            $id = db_inserisci(
                'INSERT INTO annuncio (host_id, tipo_alloggio_id, titolo, citta, descrizione, data_inizio, data_fine)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                'iisssss',
                [$host_id, $d['tipo'], $d['titolo'], $d['citta'], $d['descrizione'], $d['data_inizio'], $d['data_fine']]
            );
        } else {
            db_esegui(
                'UPDATE annuncio SET tipo_alloggio_id = ?, titolo = ?, citta = ?, descrizione = ?,
                        data_inizio = ?, data_fine = ? WHERE id = ?',
                'isssssi',
                [$d['tipo'], $d['titolo'], $d['citta'], $d['descrizione'], $d['data_inizio'], $d['data_fine'], $id]
            );
            db_esegui('DELETE FROM annuncio_servizio WHERE annuncio_id = ?', 'i', [$id]);
            db_esegui('DELETE FROM annuncio_animale WHERE annuncio_id = ?', 'i', [$id]);
        }
        foreach ($servizi as $servizio) {
            db_esegui('INSERT INTO annuncio_servizio (annuncio_id, servizio_id) VALUES (?, ?)', 'ii', [$id, $servizio]);
        }
        foreach ($animali as $animale) {
            db_esegui('INSERT INTO annuncio_animale (annuncio_id, animale_id) VALUES (?, ?)', 'ii', [$id, $animale]);
        }
        return $id;
    });
}

function foto_aggiungi(int $annuncio_id, string $file, string $alt): void
{
    $ordine = (int) db_valore('SELECT COALESCE(MAX(ordine), -1) + 1 FROM foto_annuncio WHERE annuncio_id = ?', 'i', [$annuncio_id]);
    db_esegui('INSERT INTO foto_annuncio (annuncio_id, file, alt, ordine) VALUES (?, ?, ?, ?)',
        'issi', [$annuncio_id, $file, $alt, $ordine]);
}

// Cambia la descrizione solo alle foto che appartengono all'annuncio: [id => testo].
function foto_descrivi(int $annuncio_id, array $testi): void
{
    foreach ($testi as $id_foto => $alt) {
        db_esegui('UPDATE foto_annuncio SET alt = ? WHERE id = ? AND annuncio_id = ?', 'sii', [$alt, $id_foto, $annuncio_id]);
    }
}

// Elimina solo foto che appartengono all'annuncio indicato.
function foto_elimina(int $annuncio_id, array $ids_foto): void
{
    foreach ($ids_foto as $id_foto) {
        $foto = db_riga('SELECT file FROM foto_annuncio WHERE id = ? AND annuncio_id = ?', 'ii', [$id_foto, $annuncio_id]);
        if ($foto !== null) {
            db_esegui('DELETE FROM foto_annuncio WHERE id = ?', 'i', [$id_foto]);
            elimina_foto_se_inutilizzata($foto['file']);
        }
    }
}

function annuncio_elimina(int $id): void
{
    $foto = annuncio_foto($id);
    db_esegui('DELETE FROM annuncio WHERE id = ?', 'i', [$id]);
    foreach ($foto as $f) {
        elimina_foto_se_inutilizzata($f['file']);
    }
}
