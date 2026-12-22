# Home Pals: guida rapida all'installazione e ai test

Come provare il sito sul proprio computer (Windows con XAMPP) e come pubblicarlo e verificarlo sul server del corso `tecweb.studenti.math.unipd.it`. Questa guida va anche nello ZIP di consegna.

Account di prova, uguali in locale e sul server:

| Ruolo | Nome utente | Password |
| --- | --- | --- |
| Amministratore | `admin` | `admin` |
| Utente semplice | `user` | `user` |
| Altri utenti | `marco`, `sara`, `ahmed`, `chiara`, `tommaso`, `mei`, `francoise` | `homepals1` |

---

## 1. In locale con XAMPP (Windows)

### Cosa serve

- [XAMPP](https://www.apachefriends.org/) con PHP 8.2 o successivo (contiene Apache, MariaDB, PHP e phpMyAdmin).
- Un browser aggiornato.

### Installazione

1. Aprire il **pannello di controllo di XAMPP** e premere **Start** su **Apache** e su **MySQL**.
2. Copiare **il contenuto** della cartella `src/` in `C:\xampp\htdocs\homepals\` (dentro `homepals` devono esserci direttamente `index.php`, `css/`, `php/` e le altre cartelle).
3. Aprire `http://localhost/phpmyadmin`:
   1. **Nuovo** › nome `homepals`, codifica `utf8mb4_unicode_ci` › **Crea**;
   2. selezionare il database `homepals` › **Importa** › caricare `db/struttura.sql` › **Esegui**;
   3. ripetere **Importa** con `db/popolamento.sql`.
4. In `C:\xampp\htdocs\homepals\php\` copiare `config.example.php` e rinominare la copia in `config.php`. Con XAMPP i valori predefiniti vanno già bene: host `localhost`, database `homepals`, utente `root`, password vuota. Per vedere i dettagli degli errori mentre si sviluppa, mettere `'debug' => true`. La voce `url_sito` in locale può restare vuota.
   Facoltativo: per creare le miniature delle foto caricate, in `C:\xampp\php\php.ini` togliere il punto e virgola da `;extension=gd` e riavviare Apache. Senza, le schede mostrano la foto originale.
5. Aprire **`http://localhost/homepals/`**.

### Alternativa senza Apache

Con MySQL avviato da XAMPP e il database importato, dalla cartella del progetto:

```bash
C:/xampp/php/php.exe -S localhost:8080 -t src
```

Il sito è su `http://localhost:8080/`. Il server integrato di PHP ignora i file `.htaccess`: è normale.

### Ripristinare i dati di prova

Le prove (prenotazioni, recensioni, eliminazioni) modificano il database. Per tornare allo stato iniziale basta reimportare `struttura.sql` e poi `popolamento.sql`. Le date dei dati di prova sono calcolate sul giorno dell'importazione, quindi la demo resta sempre coerente.

---

## 2. Sul server del corso (tecweb)

### Collegarsi

Il server `tecweb.studenti.math.unipd.it` si raggiunge **solo dalla rete del Dipartimento** (aule e Wi-Fi). Le credenziali sono quelle delle aule informatiche.

```bash
ssh nome_utente@tecweb.studenti.math.unipd.it
```

Su Windows 10/11 `ssh` e `scp` sono già nel Prompt dei comandi e in PowerShell; in alternativa si usano PuTTY per il terminale e FileZilla per i file.

**Da casa** serve un tunnel attraverso il gateway `paolotti.studenti.math.unipd.it` (se è irraggiungibile, `sshtorre.math.unipd.it`). In un primo terminale, da lasciare aperto:

```bash
ssh paolotti.studenti.math.unipd.it -l nome_utente -L8080:tecweb:80 -L8022:tecweb:22
```

Finché quel terminale resta aperto:

| Servizio | Indirizzo |
| --- | --- |
| Terminale | `ssh localhost -p 8022 -l nome_utente` |
| Sito | `http://localhost:8080/nome_utente/` |
| phpMyAdmin | `http://localhost:8080/phpmyadmin` |
| FileZilla | host `localhost`, porta `8022`, protocollo SFTP |

Attenzione: il tunnel usa la porta 8080, la stessa del server integrato di PHP. Prima di aprire il tunnel bisogna fermare il server locale, oppure usare altre porte nel tunnel (per esempio `-L30080:tecweb:80`, poi `http://localhost:30080/nome_utente/`).

Le istruzioni ufficiali, da ricontrollare all'inizio dell'anno, sono su http://www.studenti.math.unipd.it/tecweb/.

### Cosa c'è nella home del server

- `public_html/`: la cartella pubblicata come sito, all'indirizzo `http://tecweb.studenti.math.unipd.it/nome_utente/` (solo `http`, non `https`);
- `log/`: i log di accesso e di errore del sito, utili se compare una pagina bianca o un errore 500;
- un file di testo con le credenziali del database (il nome cambia di anno in anno: si trova con `ls ~`).

### 1. Caricare i file

Si carica **il contenuto di `src/`**, non le cartelle `db/` e `doc/`.

- **FileZilla:** a destra aprire `public_html`, a sinistra la cartella `src` del progetto, selezionare tutto il contenuto di `src` e trascinarlo a destra.
- **Da terminale (dalla cartella del progetto, in rete di Dipartimento):**

  ```bash
  scp -r -p src/* nome_utente@tecweb.studenti.math.unipd.it:public_html/
  scp -p db/struttura.sql db/popolamento.sql nome_utente@tecweb.studenti.math.unipd.it:
  ```

  Con il tunnel: `scp -P 8022 -r -p src/* nome_utente@localhost:public_html/` (e lo stesso per i file SQL).

`src/*` non copia i file nascosti: controllare che sul server ci siano anche `.htaccess` (nella cartella principale), `php/.htaccess` e `html/.htaccess` (con FileZilla vanno copiati a mano se non compaiono).

### 2. Creare il database

**Con phpMyAdmin** (`http://tecweb.studenti.math.unipd.it/phpmyadmin`): accedere con utente e password del file nella home, selezionare il database già esistente (di solito ha lo stesso nome della login), **Importa** `struttura.sql`, poi **Importa** `popolamento.sql`.

**Da terminale sul server:**

```bash
cat ~/*.txt                               # mostra utente e password del database
mysql -u utente_db -p nome_database < ~/struttura.sql
mysql -u utente_db -p nome_database < ~/popolamento.sql
```

Gli script non contengono `CREATE DATABASE`, perché sul server il database esiste già e non se ne possono creare altri.

### 3. Configurare la connessione

Il `config.php` copiato dal proprio computer contiene le credenziali di XAMPP e va sostituito. Sul server:

```bash
cd ~/public_html/php
cp config.example.php config.php
nano config.php
```

Valori da inserire: `db_host` → `localhost`, `db_nome` → nome del database, `db_utente` → utente del database, `db_password` → password del file nella home, `url_sito` → indirizzo del sito, per esempio `http://tecweb.studenti.math.unipd.it/nome_utente` (serve solo per il `rel="canonical"`), `debug` → `false`. Salvare con Ctrl+O, Invio, Ctrl+X.

### 4. Impostare i permessi

```bash
cd ~/public_html
find . -type d -exec chmod 755 {} \;     # cartelle: leggibili e attraversabili
find . -type f -exec chmod 644 {} \;     # file, compresi i .php: leggibili, non eseguibili
chgrp www-data assets/upload             # gruppo del server web (il nome si vede con: ps aux | grep apache)
chmod 775 assets/upload                  # le foto caricate dagli utenti vengono scritte qui
```

I file PHP non devono essere eseguibili: li legge l'interprete del server. La cartella `assets/upload` deve essere scrivibile dal server web, che non è il proprietario dei file: per questo scrive tramite il gruppo. Non usare `777`, che permette la scrittura a tutti gli utenti del server; se `chgrp` non è permesso, chiedere ai tecnici del laboratorio.

---

## 3. Prove da fare sul server

Dopo ogni installazione, aprire `http://tecweb.studenti.math.unipd.it/nome_utente/` e controllare:

1. la **home** mostra gli annunci in evidenza: la connessione al database funziona;
2. **Accedi** con `user`/`user`: l'area personale mostra richieste, annunci e animali;
3. **Pubblica un annuncio** con una foto: se la foto non si salva, rivedere i permessi di `assets/upload`. Nella cartella deve comparire anche la miniatura, un file che inizia con `mini-`;
4. dall'area personale, **conferma** una richiesta ricevuta e **scrivi** una recensione;
5. **Esci**, accedi con `admin`/`admin` e apri **Amministrazione**;
6. apri un indirizzo inesistente, per esempio `annuncio.php?id=99999`: deve comparire la pagina "Pagina non trovata";
7. apri `.../php/config.php` e `.../html/template/pagina.html` dal browser: deve comparire la nostra pagina "Pagina non trovata" (codice 404). Se il server non ha `mod_rewrite` compare l'errore 403 di Apache: le cartelle sono comunque chiuse. Se il server ignora i `.htaccess`, `config.php` mostra una pagina vuota (la password non compare mai) e `pagina.html` mostra il template grezzo: non è grave, ma va segnalato in relazione;
8. ricarica una pagina con il tema scuro attivato dal pulsante del menu: la scelta deve restare.

Alla fine, reimportare `struttura.sql` e `popolamento.sql` per consegnare il sito con i dati di prova puliti.

### Se qualcosa non va

| Problema | Cosa controllare |
| --- | --- |
| Pagina "Si è verificato un errore" | Dati di `php/config.php`; dettagli in `~/log/` |
| Errore 403 su tutto il sito | Permessi delle cartelle (755) e dei file (644) |
| Errore 500 solo dentro `php/` o `html/` | È il blocco dei `.htaccess`: è voluto |
| Errore 500 su tutto il sito | Il server non accetta il `.htaccess` della cartella principale: toglierlo, il sito funziona lo stesso |
| Foto non salvate | Gruppo e permessi di `assets/upload` (`775`) |
| Manca il file `mini-…` della foto caricata | Estensioni `gd` ed `exif` di PHP (`php -m`): se mancano il sito usa la foto originale. La miniatura manca anche se la foto è larga al massimo 640 px o supera i 16 milioni di pixel |
| Caratteri accentati sbagliati | Database e tabelle in `utf8mb4` (reimportare gli script SQL) |
| Il sito non si apre da casa | Serve il tunnel della sezione 2, aperto in un terminale a parte |

---

## 4. Prima della consegna

- Ripetere la validazione W3C e i controlli descritti in [validazione.md](validazione.md).
- Verificare che in `public_html/php/config.php` ci siano `'debug' => false` e l'indirizzo del sito in `url_sito`.
- Nello ZIP per Moodle mettere: il contenuto di `public_html` (senza il `config.php` con la password vera), `db/struttura.sql` e `db/popolamento.sql`, questa guida e la relazione in PDF.
