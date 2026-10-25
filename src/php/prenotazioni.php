<?php
// Model: prenotazioni. Un pet sitter chiede l'intero periodo di un'inserzione,
// l'host ne conferma una e le altre richieste in attesa vengono rifiutate.

const STATI_PRENOTAZIONE = [
    'in_attesa'  => 'In attesa di risposta',
    'confermata' => 'Confermata',
    'rifiutata'  => 'Rifiutata',
    'annullata'  => 'Annullata',
];

function prenotazione_per_id(int $id): ?array
{
    return db_riga(
        'SELECT p.*, a.host_id, a.titolo, a.data_inizio, a.data_fine
         FROM prenotazione p JOIN annuncio a ON a.id = p.annuncio_id WHERE p.id = ?',
        'i', [$id]
    );
}

function prenotazione_di_utente(int $annuncio_id, int $ospite_id): ?array
{
    return db_riga('SELECT * FROM prenotazione WHERE annuncio_id = ? AND ospite_id = ?', 'ii', [$annuncio_id, $ospite_id]);
}

/**
 * Motivo per cui l'utente non può prenotare l'inserzione, oppure null se può.
 * Le stesse regole valgono per il form (pagina annuncio) e per il salvataggio.
 */
function motivo_non_prenotabile(array $annuncio, ?array $utente): ?string
{
    if ($annuncio['stato'] !== 'disponibile') {
        return 'Questa inserzione non accetta più richieste.';
    }
    if ($utente === null) {
        return null; // il form invita ad accedere
    }
    if ((int) $annuncio['host_id'] === (int) $utente['id']) {
        return 'Questa è una tua inserzione: le richieste ricevute sono nella tua area personale.';
    }
    if (prenotazione_di_utente((int) $annuncio['id'], (int) $utente['id']) !== null) {
        return 'Hai già inviato una richiesta per questa inserzione: trovi lo stato nella tua area personale.';
    }
    return null;
}

function prenotazione_crea(int $annuncio_id, int $ospite_id, string $messaggio): int
{
    return db_inserisci('INSERT INTO prenotazione (annuncio_id, ospite_id, messaggio) VALUES (?, ?, ?)',
        'iis', [$annuncio_id, $ospite_id, $messaggio]);
}

function prenotazione_conferma(int $id, int $annuncio_id): void
{
    db_transazione(function () use ($id, $annuncio_id): void {
        db_esegui("UPDATE prenotazione SET stato = 'confermata' WHERE id = ?", 'i', [$id]);
        db_esegui("UPDATE prenotazione SET stato = 'rifiutata' WHERE annuncio_id = ? AND id <> ? AND stato = 'in_attesa'",
            'ii', [$annuncio_id, $id]);
    });
}

function prenotazione_imposta_stato(int $id, string $stato): void
{
    db_esegui('UPDATE prenotazione SET stato = ? WHERE id = ?', 'si', [$stato, $id]);
}

// Richieste ricevute dall'host sulle proprie inserzioni non ancora concluse.
function prenotazioni_ricevute(int $host_id): array
{
    return db_righe(
        'SELECT p.id, p.stato, p.messaggio, p.creata_il, a.id AS annuncio_id, a.titolo, a.data_inizio, a.data_fine,
                u.id AS ospite_id, u.nome AS ospite_nome
         FROM prenotazione p JOIN annuncio a ON a.id = p.annuncio_id JOIN utente u ON u.id = p.ospite_id
         WHERE a.host_id = ? AND a.data_fine >= CURDATE()
         ORDER BY a.data_inizio, p.creata_il',
        'i', [$host_id]
    );
}

function prenotazioni_fatte(int $ospite_id): array
{
    return db_righe(
        'SELECT p.id, p.stato, p.creata_il, a.id AS annuncio_id, a.titolo, a.citta, a.data_inizio, a.data_fine,
                u.id AS host_id, u.nome AS host_nome
         FROM prenotazione p JOIN annuncio a ON a.id = p.annuncio_id JOIN utente u ON u.id = a.host_id
         WHERE p.ospite_id = ? ORDER BY a.data_inizio DESC',
        'i', [$ospite_id]
    );
}
