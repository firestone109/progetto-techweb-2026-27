<?php
// Model: utenti.

function utente_per_id(int $id): ?array
{
    return db_riga('SELECT * FROM utente WHERE id = ?', 'i', [$id]);
}

function utente_per_username(string $username): ?array
{
    return db_riga('SELECT * FROM utente WHERE username = ?', 's', [$username]);
}

// Vero se il valore è già usato da un altro account (escludendo $escludi_id).
function utente_valore_occupato(string $colonna, string $valore, int $escludi_id = 0): bool
{
    $colonna = $colonna === 'email' ? 'email' : 'username';
    return (bool) db_valore("SELECT COUNT(*) FROM utente WHERE $colonna = ? AND id <> ?", 'si', [$valore, $escludi_id]);
}

function utente_crea(array $d): int
{
    return db_inserisci(
        'INSERT INTO utente (username, email, password_hash, nome, citta) VALUES (?, ?, ?, ?, ?)',
        'sssss',
        [$d['username'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT), $d['nome'], $d['citta']]
    );
}

function utente_aggiorna(int $id, array $d): void
{
    db_esegui(
        'UPDATE utente SET email = ?, nome = ?, citta = ?, bio = ?, foto = ? WHERE id = ?',
        'sssssi',
        [$d['email'], $d['nome'], $d['citta'], $d['bio'] === '' ? null : $d['bio'], $d['foto'], $id]
    );
}

function utente_aggiorna_password(int $id, string $password): void
{
    db_esegui('UPDATE utente SET password_hash = ? WHERE id = ?', 'si', [password_hash($password, PASSWORD_DEFAULT), $id]);
}

function e_unico_admin(array $utente): bool
{
    return $utente['ruolo'] === 'admin' && (int) db_valore("SELECT COUNT(*) FROM utente WHERE ruolo = 'admin'") === 1;
}

// Gli annunci, gli animali e le prenotazioni dell'utente vengono eliminati a cascata.
function utente_elimina(int $id): void
{
    $foto = db_righe(
        'SELECT foto AS file FROM utente WHERE id = ?
         UNION ALL SELECT a.foto FROM animale a WHERE a.proprietario_id = ?
         UNION ALL SELECT f.file FROM foto_annuncio f JOIN annuncio a ON a.id = f.annuncio_id WHERE a.host_id = ?',
        'iii', [$id, $id, $id]
    );
    db_esegui('DELETE FROM utente WHERE id = ?', 'i', [$id]);
    foreach ($foto as $f) {
        elimina_foto_se_inutilizzata($f['file']);
    }
}

function utenti_tutti(): array
{
    return db_righe(
        'SELECT u.id, u.username, u.nome, u.citta, u.ruolo, u.creato_il,
                (SELECT COUNT(*) FROM annuncio a WHERE a.host_id = u.id) AS annunci
         FROM utente u ORDER BY u.creato_il DESC'
    );
}

// Un file può essere condiviso da più righe (dati di prova): si elimina solo se nessuno lo usa più.
function elimina_foto_se_inutilizzata(?string $file): void
{
    if ($file === null || $file === '') {
        return;
    }
    $usi = db_valore(
        'SELECT (SELECT COUNT(*) FROM utente WHERE foto = ?)
              + (SELECT COUNT(*) FROM animale WHERE foto = ?)
              + (SELECT COUNT(*) FROM foto_annuncio WHERE file = ?)',
        'sss', [$file, $file, $file]
    );
    if ((int) $usi === 0) {
        elimina_foto($file);
    }
}
