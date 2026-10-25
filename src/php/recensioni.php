<?php
// Model: recensioni. Autore e destinatario si ricavano dalla prenotazione:
// autore_ruolo 'host' = l'host recensisce il pet sitter, 'ospite' = il pet sitter recensisce l'host.

// Join comune: per ogni recensione, autore e destinatario.
const SQL_RECENSIONE = "SELECT r.id, r.prenotazione_id, r.autore_ruolo, r.voto, r.testo, r.creata_il,
        a.id AS annuncio_id, a.titolo,
        IF(r.autore_ruolo = 'host', a.host_id, p.ospite_id) AS autore_id,
        IF(r.autore_ruolo = 'host', h.nome, o.nome) AS autore_nome,
        IF(r.autore_ruolo = 'host', p.ospite_id, a.host_id) AS destinatario_id,
        IF(r.autore_ruolo = 'host', o.nome, h.nome) AS destinatario_nome
    FROM recensione r
    JOIN prenotazione p ON p.id = r.prenotazione_id
    JOIN annuncio a ON a.id = p.annuncio_id
    JOIN utente h ON h.id = a.host_id
    JOIN utente o ON o.id = p.ospite_id";

// $ruolo: 'host' = recensioni ricevute come host, 'ospite' = ricevute come pet sitter.
function recensioni_ricevute(int $utente_id, string $ruolo): array
{
    if ($ruolo === 'host') {
        return db_righe(SQL_RECENSIONE . " WHERE r.autore_ruolo = 'ospite' AND a.host_id = ? ORDER BY r.creata_il DESC", 'i', [$utente_id]);
    }
    return db_righe(SQL_RECENSIONE . " WHERE r.autore_ruolo = 'host' AND p.ospite_id = ? ORDER BY r.creata_il DESC", 'i', [$utente_id]);
}

// [media, numero] delle recensioni ricevute nel ruolo indicato.
function media_ricevuta(int $utente_id, string $ruolo): array
{
    $sql = $ruolo === 'host'
        ? "SELECT AVG(r.voto), COUNT(*) FROM recensione r JOIN prenotazione p ON p.id = r.prenotazione_id
           JOIN annuncio a ON a.id = p.annuncio_id WHERE r.autore_ruolo = 'ospite' AND a.host_id = ?"
        : "SELECT AVG(r.voto), COUNT(*) FROM recensione r JOIN prenotazione p ON p.id = r.prenotazione_id
           WHERE r.autore_ruolo = 'host' AND p.ospite_id = ?";
    $riga = db_esegui($sql, 'i', [$utente_id])->get_result()->fetch_row();
    return [$riga[0] === null ? null : (float) $riga[0], (int) $riga[1]];
}

function recensione_per_id(int $id): ?array
{
    return db_riga(SQL_RECENSIONE . ' WHERE r.id = ?', 'i', [$id]);
}

function recensione_di(int $prenotazione_id, string $autore_ruolo): ?array
{
    return db_riga(SQL_RECENSIONE . ' WHERE r.prenotazione_id = ? AND r.autore_ruolo = ?', 'is', [$prenotazione_id, $autore_ruolo]);
}

function recensioni_scritte(int $utente_id): array
{
    return db_righe(
        SQL_RECENSIONE . " WHERE (r.autore_ruolo = 'host' AND a.host_id = ?) OR (r.autore_ruolo = 'ospite' AND p.ospite_id = ?)
        ORDER BY r.creata_il DESC",
        'ii', [$utente_id, $utente_id]
    );
}

function recensioni_tutte(): array
{
    return db_righe(SQL_RECENSIONE . ' ORDER BY r.creata_il DESC');
}

// Ruolo dell'utente nella prenotazione ('host' o 'ospite'), null se non ne fa parte.
function ruolo_in_prenotazione(array $prenotazione, int $utente_id): ?string
{
    if ((int) $prenotazione['host_id'] === $utente_id) {
        return 'host';
    }
    if ((int) $prenotazione['ospite_id'] === $utente_id) {
        return 'ospite';
    }
    return null;
}

// Si recensisce solo un soggiorno confermato e già terminato.
function prenotazione_recensibile(array $prenotazione): bool
{
    return $prenotazione['stato'] === 'confermata' && $prenotazione['data_fine'] < oggi();
}

// Soggiorni conclusi in cui l'utente non ha ancora scritto la sua recensione.
function recensioni_da_scrivere(int $utente_id): array
{
    return db_righe(
        "SELECT p.id AS prenotazione_id, a.id AS annuncio_id, a.titolo, a.data_fine,
                IF(a.host_id = ?, 'host', 'ospite') AS ruolo,
                IF(a.host_id = ?, o.nome, h.nome) AS altro_nome
         FROM prenotazione p JOIN annuncio a ON a.id = p.annuncio_id
         JOIN utente h ON h.id = a.host_id JOIN utente o ON o.id = p.ospite_id
         WHERE p.stato = 'confermata' AND a.data_fine < CURDATE() AND (a.host_id = ? OR p.ospite_id = ?)
           AND NOT EXISTS (SELECT 1 FROM recensione r WHERE r.prenotazione_id = p.id
                           AND r.autore_ruolo = IF(a.host_id = ?, 'host', 'ospite'))
         ORDER BY a.data_fine DESC",
        'iiiii', [$utente_id, $utente_id, $utente_id, $utente_id, $utente_id]
    );
}

function recensione_salva(?int $id, int $prenotazione_id, string $autore_ruolo, int $voto, string $testo): void
{
    if ($id === null) {
        db_esegui('INSERT INTO recensione (prenotazione_id, autore_ruolo, voto, testo) VALUES (?, ?, ?, ?)',
            'isis', [$prenotazione_id, $autore_ruolo, $voto, $testo]);
    } else {
        db_esegui('UPDATE recensione SET voto = ?, testo = ? WHERE id = ?', 'isi', [$voto, $testo, $id]);
    }
}

function recensione_elimina(int $id): void
{
    db_esegui('DELETE FROM recensione WHERE id = ?', 'i', [$id]);
}
