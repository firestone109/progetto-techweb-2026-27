# Home Pals

Progetto di Tecnologie Web (Università di Padova, A.A. 2026-27): sito di *house sitting* e *pet sitting* ispirato a TrustedHousesitters. Chi parte pubblica un annuncio con la propria casa e i propri animali; chi ama viaggiare prenota la casa e se ne prende cura. Alla fine del soggiorno host e pet sitter si recensiscono a vicenda.

Piano di progetto e scelte motivate: [doc/piano_progetto.md](doc/piano_progetto.md). Contrasti della palette: [doc/contrasti.md](doc/contrasti.md).

## Struttura

| Cartella | Contenuto |
| --- | --- |
| `src/` | Il sito da pubblicare. Le pagine PHP (controller) stanno nella radice, così tutti i link sono relativi e il sito funziona in qualunque cartella. |
| `src/php/` | Model (query: `utenti.php`, `annunci.php`, `animali.php`, `prenotazioni.php`, `recensioni.php`), libreria comune (`db.php`, `template.php`, `viste.php`, `sessione.php`, `validazione.php`, `utilita.php`), avvio (`avvio.php`) e configurazione. |
| `src/html/pages/` | Corpo di ogni pagina, HTML con segnaposto `{{chiave}}`. |
| `src/html/template/` | Scheletro comune (`pagina.html`) e, in `componenti/`, i frammenti ripetuti (card, righe di tabella, voci di menu...). |
| `src/css/` | `style.css` (schermo, mobile first, temi chiaro e scuro) e `print.css` (stampa). |
| `src/js/` | `script.js`: menu a scomparsa, validazione dei form, contatore di caratteri, "Mostra password". Il sito funziona anche senza. |
| `src/assets/` | Logo, icone, font (`fonts/`) e foto caricate (`upload/`). |
| `db/` | `struttura.sql` (tabelle) e `popolamento.sql` (dati di prova). |
| `doc/` | Piano, analisi SEO, contrasti, materiali per la relazione. Non va pubblicata sul server. |

## Account di prova

| Ruolo | Nome utente | Password |
| --- | --- | --- |
| Amministratore | `admin` | `admin` |
| Utente semplice | `user` | `user` |
| Altri utenti | `marco`, `sara`, `ahmed`, `chiara`, `tommaso`, `mei`, `francoise` | `homepals1` |

`user` ha già annunci con richieste da confermare, richieste inviate in tutti gli stati, soggiorni conclusi e una recensione da scrivere. Nel database ci sono solo gli hash delle password (`password_hash`).

## Avvio in locale (Windows, XAMPP)

1. Installare [XAMPP](https://www.apachefriends.org/) (Apache, MariaDB, PHP 8.2 o successivo) e avviare **Apache** e **MySQL** dal pannello di controllo.
2. Copiare il contenuto di `src/` in una cartella di `C:\xampp\htdocs\`, per esempio `C:\xampp\htdocs\homepals\`.
3. Aprire `http://localhost/phpmyadmin`, creare il database `homepals` con codifica `utf8mb4_unicode_ci`, poi dalla scheda **Importa** caricare nell'ordine `db/struttura.sql` e `db/popolamento.sql`.
4. In `homepals\php\` copiare `config.example.php` in `config.php` e controllare i dati: in XAMPP utente `root` e password vuota.
5. Aprire `http://localhost/homepals/`.

In alternativa, dalla cartella del progetto con il server integrato di PHP:

```bash
C:/xampp/php/php.exe -S localhost:8080 -t src
```

Le date dei dati di prova sono relative al giorno dell'importazione: reimportando i due file SQL la demo torna sempre coerente.

## Installazione sul server tecweb

1. Copiare il contenuto di `src/` nella cartella pubblica del proprio account (per esempio `~/public_html/`).
2. Importare `db/struttura.sql` e poi `db/popolamento.sql` nel database che ha lo stesso nome della login (gli script non contengono `CREATE DATABASE`).
3. Creare `php/config.php` da `config.example.php`: host `localhost`, database e utente uguali alla login, password presa dal file di testo nella home, indirizzo del sito in `url_sito`, `debug` a `false`.
4. Permessi: cartelle `755`, file `644` (anche i `.php`), cartella `assets/upload/` scrivibile dal server web (`chgrp www-data assets/upload` e `chmod 775 assets/upload`; mai `777`. Se `chgrp` non è permesso, chiedere ai tecnici del laboratorio).
5. I file `.htaccess` in `php/` e `html/` fanno comparire la pagina 404 a chi prova ad aprire dal browser logica e template; quello nella cartella principale mostra la nostra pagina 404 per gli indirizzi inesistenti. Se il server li ignora il sito funziona comunque.

## Vincoli funzionali e consegna

- Inserimento, pubblicazione, modifica e cancellazione: annunci (con foto), animali, prenotazioni, recensioni, profilo; moderazione da parte dell'amministratore.
- Campi di testo libero: descrizione dell'annuncio, abitudini dell'animale, messaggio di prenotazione, recensione, presentazione del profilo.
- Validazione con le stesse regole lato client (`js/script.js`, attributi dei campi) e lato server (`php/validazione.php`); il server non dipende dal client.
- Consegna su tecweb e ZIP su Moodle con sorgenti, dump del database e relazione. Regole complete: [doc/regole_progetto.txt](doc/regole_progetto.txt).

## Divisione dei task

| Membro  | Responsabilita' iniziali |
| ---     | --- |
| Francy  |  |
| Diana   |  |
| Giorgia |  |
| Luca    |  |
