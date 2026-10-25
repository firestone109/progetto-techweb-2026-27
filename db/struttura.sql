-- Struttura del database di Home Pals (MariaDB 10.4+ / 11.8).
-- Solo istruzioni DROP e CREATE TABLE: i dati di prova sono in popolamento.sql.
-- Non contiene CREATE DATABASE: sul server tecweb il database esiste già
-- e ha lo stesso nome della login. Importare dentro il database scelto.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS recensione;
DROP TABLE IF EXISTS prenotazione;
DROP TABLE IF EXISTS annuncio_animale;
DROP TABLE IF EXISTS animale;
DROP TABLE IF EXISTS foto_annuncio;
DROP TABLE IF EXISTS annuncio_servizio;
DROP TABLE IF EXISTS annuncio;
DROP TABLE IF EXISTS servizio;
DROP TABLE IF EXISTS specie;
DROP TABLE IF EXISTS tipo_alloggio;
DROP TABLE IF EXISTS utente;

SET FOREIGN_KEY_CHECKS = 1;

-- Account: lo stesso utente può essere host (pubblica inserzioni)
-- e pet sitter (prenota le case degli altri).
CREATE TABLE utente (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username       VARCHAR(30)  NOT NULL,
    email          VARCHAR(254) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    nome           VARCHAR(50)  NOT NULL,
    citta          VARCHAR(50)  NOT NULL,
    bio            TEXT         NULL,
    foto           VARCHAR(100) NULL,
    ruolo          ENUM('utente', 'admin') NOT NULL DEFAULT 'utente',
    creato_il      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_utente_username (username),
    UNIQUE KEY uq_utente_email (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Tabelle di riferimento: alimentano i filtri della ricerca.
CREATE TABLE tipo_alloggio (
    id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome  VARCHAR(40) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tipo_alloggio_nome (nome)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE specie (
    id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome  VARCHAR(40) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_specie_nome (nome)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE servizio (
    id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome  VARCHAR(40) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_servizio_nome (nome)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Inserzione: una casa da custodire per un periodo.
-- Lo stato (disponibile, assegnata, conclusa) si ricava da date e prenotazioni.
CREATE TABLE annuncio (
    id                INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    host_id           INT UNSIGNED     NOT NULL,
    tipo_alloggio_id  TINYINT UNSIGNED NOT NULL,
    titolo            VARCHAR(80)      NOT NULL,
    citta             VARCHAR(50)      NOT NULL,
    descrizione       TEXT             NOT NULL,
    data_inizio       DATE             NOT NULL,
    data_fine         DATE             NOT NULL,
    creato_il         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modificato_il     DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_annuncio_citta (citta),
    KEY idx_annuncio_date (data_inizio, data_fine),
    CONSTRAINT fk_annuncio_host FOREIGN KEY (host_id)
        REFERENCES utente (id) ON DELETE CASCADE,
    CONSTRAINT fk_annuncio_tipo FOREIGN KEY (tipo_alloggio_id)
        REFERENCES tipo_alloggio (id),
    CONSTRAINT ck_annuncio_date CHECK (data_fine >= data_inizio)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE annuncio_servizio (
    annuncio_id  INT UNSIGNED     NOT NULL,
    servizio_id  TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (annuncio_id, servizio_id),
    CONSTRAINT fk_as_annuncio FOREIGN KEY (annuncio_id)
        REFERENCES annuncio (id) ON DELETE CASCADE,
    CONSTRAINT fk_as_servizio FOREIGN KEY (servizio_id)
        REFERENCES servizio (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Ogni foto ha il testo alternativo scritto da chi la carica.
CREATE TABLE foto_annuncio (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    annuncio_id  INT UNSIGNED     NOT NULL,
    file         VARCHAR(100)     NOT NULL,
    alt          VARCHAR(150)     NOT NULL,
    ordine       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    CONSTRAINT fk_foto_annuncio FOREIGN KEY (annuncio_id)
        REFERENCES annuncio (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Gli animali appartengono al proprietario e si collegano alle inserzioni
-- tramite annuncio_animale: non vanno ricopiati a ogni inserzione.
CREATE TABLE animale (
    id               INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    proprietario_id  INT UNSIGNED     NOT NULL,
    specie_id        TINYINT UNSIGNED NOT NULL,
    nome             VARCHAR(40)      NOT NULL,
    razza            VARCHAR(50)      NULL,
    eta              TINYINT UNSIGNED NULL,
    note             TEXT             NULL,
    foto             VARCHAR(100)     NULL,
    foto_alt         VARCHAR(150)     NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_animale_proprietario FOREIGN KEY (proprietario_id)
        REFERENCES utente (id) ON DELETE CASCADE,
    CONSTRAINT fk_animale_specie FOREIGN KEY (specie_id)
        REFERENCES specie (id),
    CONSTRAINT ck_animale_eta CHECK (eta IS NULL OR eta <= 40)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE annuncio_animale (
    annuncio_id  INT UNSIGNED NOT NULL,
    animale_id   INT UNSIGNED NOT NULL,
    PRIMARY KEY (annuncio_id, animale_id),
    CONSTRAINT fk_aa_annuncio FOREIGN KEY (annuncio_id)
        REFERENCES annuncio (id) ON DELETE CASCADE,
    CONSTRAINT fk_aa_animale FOREIGN KEY (animale_id)
        REFERENCES animale (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Richiesta di un pet sitter per l'intero periodo di un'inserzione.
CREATE TABLE prenotazione (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    annuncio_id  INT UNSIGNED NOT NULL,
    ospite_id    INT UNSIGNED NOT NULL,
    messaggio    TEXT         NOT NULL,
    stato        ENUM('in_attesa', 'confermata', 'rifiutata', 'annullata')
                 NOT NULL DEFAULT 'in_attesa',
    creata_il    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_prenotazione (annuncio_id, ospite_id),
    CONSTRAINT fk_prenotazione_annuncio FOREIGN KEY (annuncio_id)
        REFERENCES annuncio (id) ON DELETE CASCADE,
    CONSTRAINT fk_prenotazione_ospite FOREIGN KEY (ospite_id)
        REFERENCES utente (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Una recensione per parte per prenotazione. Autore e destinatario si
-- ricavano da prenotazione, annuncio e autore_ruolo (niente dati ridondanti).
CREATE TABLE recensione (
    id               INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    prenotazione_id  INT UNSIGNED     NOT NULL,
    autore_ruolo     ENUM('host', 'ospite') NOT NULL,
    voto             TINYINT UNSIGNED NOT NULL,
    testo            TEXT             NOT NULL,
    creata_il        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modificata_il    DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_recensione (prenotazione_id, autore_ruolo),
    CONSTRAINT fk_recensione_prenotazione FOREIGN KEY (prenotazione_id)
        REFERENCES prenotazione (id) ON DELETE CASCADE,
    CONSTRAINT ck_recensione_voto CHECK (voto BETWEEN 1 AND 5)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
