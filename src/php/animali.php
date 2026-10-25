<?php
// Model: animali. Appartengono al proprietario e si collegano alle inserzioni.

function animale_per_id(int $id): ?array
{
    return db_riga(
        'SELECT an.*, s.nome AS specie, u.nome AS proprietario_nome
         FROM animale an JOIN specie s ON s.id = an.specie_id JOIN utente u ON u.id = an.proprietario_id
         WHERE an.id = ?',
        'i', [$id]
    );
}

function animali_di_utente(int $proprietario_id): array
{
    return db_righe(
        'SELECT an.id, an.nome, an.razza, an.eta, an.foto, an.foto_alt, s.nome AS specie
         FROM animale an JOIN specie s ON s.id = an.specie_id
         WHERE an.proprietario_id = ? ORDER BY an.nome',
        'i', [$proprietario_id]
    );
}

// Inserzioni in cui compare l'animale, dalla più recente.
function annunci_di_animale(int $animale_id): array
{
    return db_righe(
        'SELECT a.id, a.titolo, a.citta, a.data_inizio, a.data_fine
         FROM annuncio_animale x JOIN annuncio a ON a.id = x.annuncio_id
         WHERE x.animale_id = ? ORDER BY a.data_inizio DESC',
        'i', [$animale_id]
    );
}

function animale_salva(?int $id, int $proprietario_id, array $d): int
{
    $note = $d['note'] === '' ? null : $d['note'];
    $razza = $d['razza'] === '' ? null : $d['razza'];
    if ($id === null) {
        return db_inserisci(
            'INSERT INTO animale (proprietario_id, specie_id, nome, razza, eta, note, foto, foto_alt)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'iississs',
            [$proprietario_id, $d['specie'], $d['nome'], $razza, $d['eta'], $note, $d['foto'], $d['foto_alt']]
        );
    }
    db_esegui(
        'UPDATE animale SET specie_id = ?, nome = ?, razza = ?, eta = ?, note = ?, foto = ?, foto_alt = ? WHERE id = ?',
        'ississsi',
        [$d['specie'], $d['nome'], $razza, $d['eta'], $note, $d['foto'], $d['foto_alt'], $id]
    );
    return $id;
}

function animale_elimina(int $id): void
{
    $foto = db_valore('SELECT foto FROM animale WHERE id = ?', 'i', [$id]);
    db_esegui('DELETE FROM animale WHERE id = ?', 'i', [$id]);
    elimina_foto_se_inutilizzata($foto);
}
