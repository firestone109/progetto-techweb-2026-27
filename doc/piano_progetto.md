# Home Pals: piano di progetto

Piano di realizzazione del progetto di Tecnologie Web 2026-27. Ogni scelta rimanda alle specifiche d'esame e alle guide del corso (HTML, CSS, Accessibilità, SEO, Progettazione, Web design, PHP, JavaScript). In fondo: ordine di lavoro e domande aperte.

---

## 1. Specifiche d'esame e dove vengono soddisfatte

| Specifica (pena insufficienza) | Soluzione in Home Pals |
| --- | --- |
| HTML5, sintassi XML, degradazione elegante | `<!DOCTYPE html>`, markup polyglot (void chiusi, attributi sempre con valore, `&amp;` negli URL), `xmlns`+`lang`+`xml:lang`; ogni pagina funziona senza CSS, senza JS e senza immagini |
| Layout con CSS puro, Flex e Grid premiati | Grid per lo scheletro di pagina (da tablet in su) e per le griglie di card; Flex per header, menu, righe di form, footer; `@supports (display: grid)` con fallback a flusso normale |
| Separazione contenuto / presentazione / comportamento | HTML solo nei template `src/html/`, stile solo in `src/css/`, comportamento solo in `src/js/`, PHP solo logica in `src/php/` e pagine; nessuno `style=""`, nessun `onclick=""`, nessun `echo` di HTML |
| Accessibile a tutte le categorie | WCAG 2.2 livello AA come obiettivo: vedi sezione 8 |
| Contenuti facilmente reperibili | Menu identico ovunque (meno di 7 voci), breadcrumb, ricerca a faccette, area personale con elenchi "i miei...", footer con link utili |
| PHP che raccoglie e pubblica dati, con modifica e cancellazione | CRUD completo su annunci, foto, animali, prenotazioni, recensioni, profilo; moderazione admin |
| Almeno un campo di testo libero | Descrizione annuncio, note animale, messaggio di prenotazione, testo recensione, biografia |
| Controllo input lato client e server | Stesse regole (stesse regex con `u`, stesse lunghezze) in `src/js/script.js` e `src/php/validazione.php`; il server non si fida mai del client |
| Dati in database, preferibilmente normalizzato | MariaDB, 10 tabelle in 3FN (sezione 5) |
| Relazione con analisi utenti, ricerche, azioni SEO | Scaletta in sezione 14, bozza tecnica in `doc/` |
| Browser e dimensioni dello schermo | Mobile first, breakpoint in `em`, test da 320 px a desktop, stampa, modalità scura, movimento ridotto |
| admin/admin, user/user, link relativi, permessi PHP | Account nei dati di prova; tutte le pagine allo stesso livello di cartella, quindi link e redirect relativi; istruzioni permessi in README e relazione |

Errori del progetto da 27/30 da non ripetere: gerarchia dei titoli imprecisa, meta uguali in tutte le pagine, `br` al posto di `dl`, input di soli spazi accettato dal JS, `alt` generici, `abbr` per il nome del sito.

---

## 2. Utenti e ruoli

| Classe | Cosa può fare | Credenziali per la correzione |
| --- | --- | --- |
| Visitatore | Cercare e leggere annunci, animali, profili e recensioni; registrarsi | nessuna |
| Utente registrato | Tutto il precedente; come **host** pubblica annunci e animali e gestisce le prenotazioni ricevute; come **pet sitter** prenota case; recensisce dopo la fine del soggiorno; modifica/cancella i propri dati e il proprio account | `user` / `user` |
| Amministratore | Tutto il precedente più moderazione: elimina qualunque annuncio, recensione o utente | `admin` / `admin` |

Un unico account può fare sia da host sia da pet sitter (come su TrustedHousesitters, ma senza abbonamenti). Le recensioni ricevute sono mostrate separate per ruolo.

---

## 3. Mappa del sito

Tutte le pagine sono file PHP nella radice di `src/` (accanto a `index.php`): così ogni link relativo è semplice (`annuncio.php?id=3`, `css/style.css`) e il sito funziona in qualunque cartella.

**Pubbliche**

| Pagina | Contenuto |
| --- | --- |
| `index.php` | Presentazione, form di ricerca rapida (GET), ultimi annunci, "come funziona" in tre passi, invito a registrarsi |
| `annunci.php` | Elenco con ricerca a faccette in GET (città, periodo, specie, tipo di alloggio, solo disponibili), paginazione, card in griglia |
| `annuncio.php?id=` | Foto, dati della casa in `dl`, periodo, servizi, animali (link alle loro pagine), scheda dell'host con media voti, form di prenotazione o motivo per cui non è disponibile |
| `animale.php?id=` | Foto, specie, età, abitudini e cure, proprietario, annunci in cui compare |
| `profilo.php?id=` | Nome, città, biografia, iscritto dal, media "come host" e "come pet sitter" in testo ("4,5 su 5, 12 recensioni"), recensioni ricevute in due sezioni, annunci attivi |
| `come-funziona.php` | Domande frequenti in `dl` (testi dell'utente, pagina pensata per le ricerche informative) |
| `accessibilita.php` | Dichiarazione di accessibilità con canale di segnalazione (richiamo AGID) |
| `crediti.php` | Autori e licenze aperte delle foto dei dati di prova (aggiunta per il bando: nessuna violazione di copyright) |
| `accedi.php`, `registrati.php` | Login e registrazione |
| `404.php` | Errore con codice HTTP 404, tono cordiale e link utili |

**Private (utente autenticato)**

| Pagina | Contenuto |
| --- | --- |
| `area-personale.php` | I miei annunci, i miei animali, prenotazioni ricevute, prenotazioni fatte, recensioni da scrivere; tabelle responsive |
| `annuncio-modifica.php[?id=]` | Crea o modifica annuncio: dati, servizi, animali da includere, foto (aggiunta con testo alternativo obbligatorio, rimozione) |
| `animale-modifica.php[?id=]` | Crea o modifica animale |
| `profilo-modifica.php` | Dati del profilo, foto, cambio password, eliminazione account |
| `elimina.php?tipo=&id=` | Pagina di conferma unica prima di ogni eliminazione (GET mostra, POST elimina) |
| `prenotazione.php` | Solo POST: crea, accetta, rifiuta, annulla |
| `recensione-modifica.php?prenotazione=` | Scrive o modifica la propria recensione |
| `esci.php` | Solo POST: logout |
| `admin.php` | Solo admin: elenchi di utenti, annunci e recensioni con azioni di eliminazione |

Menu: Home · Annunci · Come funziona · Accedi / Registrati oppure Area personale / Esci (Esci è un piccolo form POST). La voce della pagina corrente non è un link.

---

## 4. Flussi principali e regole di dominio

1. **Annuncio**: l'host indica città, tipo di alloggio, descrizione, servizi, periodo (`data_inizio` ≥ oggi, `data_fine` ≥ inizio, massimo un anno), almeno una foto con testo alternativo, gli animali (scelti tra i propri, facoltativi).
2. **Prenotazione**: un pet sitter chiede l'intero periodo con un messaggio. Non si può prenotare il proprio annuncio, né due volte lo stesso, né uno già assegnato o iniziato.
3. **Gestione**: l'host conferma una richiesta; le altre in attesa diventano rifiutate nella stessa transazione. Il pet sitter può annullare prima dell'inizio. Con una prenotazione confermata le date non si modificano e l'host non può eliminare l'annuncio (l'admin sì), per non cancellare recensioni altrui.
4. **Recensioni**: dopo `data_fine` di una prenotazione confermata ciascuna parte scrive una recensione (voto 1-5 e testo); può modificarla o eliminarla. Una per parte per prenotazione.
5. **Stato dell'annuncio** (disponibile / assegnato / concluso) è calcolato dalle date e dalle prenotazioni, non salvato: niente dati ridondanti.

Ogni salvataggio o eliminazione termina con redirect (Post/Redirect/Get) e un messaggio di conferma nella pagina successiva.

---

## 5. Database (MariaDB, InnoDB, utf8mb4)

```
utente(id PK, username UQ, email UQ, password_hash, nome, citta, bio NULL,
       foto NULL, ruolo ENUM('utente','admin'), creato_il)
tipo_alloggio(id PK, nome UQ)                       -- appartamento, casa, villa...
specie(id PK, nome UQ)                              -- cane, gatto, coniglio...
servizio(id PK, nome UQ)                            -- giardino, wifi, auto necessaria...
annuncio(id PK, host_id FK→utente, tipo_alloggio_id FK, titolo, citta,
         descrizione, data_inizio, data_fine, creato_il, modificato_il)
annuncio_servizio(annuncio_id FK, servizio_id FK, PK(entrambi))
foto_annuncio(id PK, annuncio_id FK, file, alt, ordine)
animale(id PK, proprietario_id FK→utente, specie_id FK, nome, razza NULL,
        eta NULL, note NULL, foto NULL, foto_alt NULL)
annuncio_animale(annuncio_id FK, animale_id FK, PK(entrambi))
prenotazione(id PK, annuncio_id FK, ospite_id FK→utente, messaggio,
             stato ENUM('in_attesa','confermata','rifiutata','annullata'),
             creata_il, UQ(annuncio_id, ospite_id))
recensione(id PK, prenotazione_id FK, autore_ruolo ENUM('host','ospite'),
           voto TINYINT CHECK 1-5, testo, creata_il, modificata_il,
           UQ(prenotazione_id, autore_ruolo))
```

- Gli animali appartengono al proprietario e vengono collegati agli annunci con `annuncio_animale`: lo stesso animale non va ricopiato a ogni annuncio.
- Autore e destinatario di una recensione si ricavano da prenotazione, annuncio e `autore_ruolo`: salvarli sarebbe una dipendenza transitiva.
- Tabelle di lookup per tipo di alloggio, specie e servizi: alimentano i filtri della ricerca.
- `ON DELETE CASCADE` dove l'entità figlia non ha senso da sola; `CHECK` su voto e date.
- `db/struttura.sql`: `DROP TABLE IF EXISTS` in ordine inverso e `CREATE TABLE`, senza `CREATE DATABASE` (su tecweb il DB esiste già). `db/popolamento.sql`: dati di prova con hash generati da `password_hash`.
- Schema ER in `doc/schema_ER.png` per la relazione.

---

## 6. Architettura e struttura delle cartelle

Si mantiene la struttura esistente. Contenuto previsto:

```
src/
  index.php, annunci.php, annuncio.php, ...   pagine (solo logica, nessun HTML)
  assets/img/            logo, icone SVG, immagini di presentazione
  assets/upload/         foto caricate dagli utenti e miniature mini-… (scrivibile dal server)
  css/style.css          unico foglio per lo schermo
  css/print.css          foglio di stampa (media="print")
  html/template/         scheletro di pagina e componenti ripetuti (card, recensione, messaggi)
  html/pages/            corpo di ogni pagina, con segnaposto {{chiave}}
  js/script.js           unico script, caricato con defer
  php/config.php         credenziali DB (fuori da git) + config.example.php
  php/db.php             connessione MySQLi a oggetti, utf8mb4, eccezioni
  php/template.php       carica i template e sostituisce i segnaposto (escape di default)
  php/sessione.php       sessione, login, permessi, token CSRF
  php/validazione.php    regole condivise con il JS
  php/utilita.php        redirect, messaggi flash, 404, date in italiano, upload
  php/utenti.php, annunci.php, animali.php, prenotazioni.php, recensioni.php   query
db/struttura.sql, db/popolamento.sql
doc/                     relazione, schema ER, analisi SEO, questo piano
```

**Pattern: Model-View leggero (con le pagine nel ruolo di controller)**

| Livello | Dove | Cosa fa | Cosa non fa mai |
| --- | --- | --- | --- |
| Model | `src/php/utenti.php`, `annunci.php`, `animali.php`, `prenotazioni.php`, `recensioni.php` (+ `db.php`) | Query con prepared statement e regole di dominio (chi può prenotare, quando si recensisce); restituisce array di dati | Stampare output, leggere `$_GET`/`$_POST` |
| View | `src/html/template/` e `src/html/pages/` + `src/php/template.php` | HTML puro con segnaposto `{{chiave}}`; il renderer fa l'escape e compone i componenti (una card per ogni annuncio, concatenate) | Contenere logica, cicli o query |
| Controller | le pagine in `src/` (`annuncio.php`, `annuncio-modifica.php`, ...) | Legge e valida l'input, controlla sessione e permessi, chiama il model, sceglie la view o fa il redirect | Contenere HTML o SQL |

Perché questa forma e non un MVC "completo" con front controller unico (`index.php?pagina=...`) e router: le URL resterebbero meno leggibili per utenti e motori di ricerca, l'URL rewriting non è garantito su tecweb, e i link relativi diventerebbero più fragili. Una pagina PHP per ogni URL dà la stessa separazione dei livelli con meno codice, è il modello indicato dalle note del corso (template con segnaposto riempiti con `str_replace`) e si spiega facilmente all'orale. Niente framework né librerie esterne. Il codice PHP è tutto a funzioni, MySQLi tutto a oggetti (stile coerente, come chiede la guida PHP).

**Scostamenti (piccoli, motivati)**
1. `css/print.css` in più rispetto a `style.css`: richiesto dalle slide sulla stampa e scaricato dal browser solo per la stampa.
2. Sottocartelle `assets/img/` e `assets/upload/`: separare file statici e caricamenti semplifica permessi e `.gitignore`.
3. `php/config.example.php`: modello versionato del file di configurazione ignorato da git.
4. `.htaccess` in `src/php/` e `src/html/`: a chi apre direttamente logica e template risponde la nostra pagina 404 (con `Require all denied` di riserva se manca `mod_rewrite`); se il server lo ignora non succede nulla.
5. `.gitignore`: il percorso `/public_html/php/config.php` va corretto in `/src/php/config.php`.
6. Sottocartella `html/template/componenti/`: i quasi 100 frammenti ripetuti (card, righe di tabella, voci di menu, opzioni) separati dallo scheletro di pagina, così `html/template/` resta leggibile. Ogni frammento è HTML puro: nel PHP non c'è markup.
7. `php/viste.php`: funzioni della View che compongono i frammenti (card, tabelle, paginazione), separate dal Model.
8. `doc/strumenti/contrasti.js`: script che ricalcola i contrasti della palette dopo una modifica dei colori.

---

## 7. Front-end

**HTML**: landmark `header`, `nav` (con `aria-label` per menu e breadcrumb), `main id="contenuto"`, `footer`; un `h1` per pagina, `h2` per le sezioni, `h3` per gli elementi delle liste; annunci come `article` in una `ul`; `dl` per i dati; `time datetime` per le date; tabelle solo in area personale e admin.

**CSS**
- Mobile first; breakpoint `min-width: 40em` e `64em`; unità relative (`em`, `%`, `fr`); righe di testo massimo 40em; interlinea 1,5.
- Card: `grid-template-columns: repeat(auto-fill, minmax(17em, 1fr))`; immagini con `aspect-ratio` e `object-fit`.
- **Palette modificabile**: tutti i colori in variabili su `:root` all'inizio di `style.css` (circa 12 token: sfondo, superficie, testo, testo secondario, primario, accento, link, link visitato, focus, errore, successo, avviso). Cambiando quei valori cambia tutto il sito. Una seconda serie per `prefers-color-scheme: dark`. Ogni coppia testo/sfondo sarà verificata con uno script (rapporto ≥ 4,5:1) e documentata in relazione.
- Proposta di base: crema caldo come sfondo (niente bianco puro), testo quasi nero caldo, verde petrolio come primario, terracotta come accento per le azioni principali.
- Effetti sobri: angoli arrotondati, ombra leggera sulle card, transizioni brevi solo dentro `prefers-reduced-motion: no-preference`.
- Focus: contorno spesso con `outline` (resta visibile anche con i colori forzati di Windows).
- Stampa: niente menu, ricerca, pulsanti e skip link; testo scuro su bianco con titoli nel colore del logo; schede su due colonne, mai tagliate tra due pagine; moduli stampati con i campi; URL dopo i link del contenuto e indirizzo della pagina nel piede.
- Tabelle responsive con `data-title` (tecnica delle slide).

**JavaScript** (`script.js`, miglioramento progressivo, regole della guida JS)
- `"use strict"`, `let`/`const`, `addEventListener`, `textContent`, `classList`; nessun attributo `on*` nel markup; controllo dei requisiti minimi prima di partire.
- Menu a scomparsa su schermi piccoli (`button` con `aria-expanded`); senza JS il menu resta visibile.
- Validazione dei form al submit e all'uscita dal campo, con messaggi presi da attributi `data-msg-*` e mostrati accanto al campo (`aria-invalid`, `aria-describedby`, focus sul primo errore). Il JS imposta `novalidate` sul form: senza JS restano i controlli nativi HTML5 e quelli PHP.
- Contatore di caratteri per le aree di testo (`aria-live="polite"`), data minima di fine aggiornata in base all'inizio, pulsante "Mostra password".

---

## 8. Accessibilità (obiettivo WCAG 2.2 AA)

- Link "Salta al contenuto" visibile al focus; `main` con `tabindex="-1"`.
- Lingua `it`, parole inglesi marcate (`Home Pals`, `host`, `pet sitter`...); niente `abbr` per il nome del sito.
- Titoli in ordine; ancore descrittive (titolo dell'annuncio, mai "clicca qui"); link sottolineati e visitati distinguibili.
- Immagini: `alt` obbligatorio scritto da chi carica la foto; foto profilo "Foto profilo di Nome"; decorazioni nel CSS.
- Form: `label` per ogni campo, `fieldset`/`legend` per gruppi (date, servizi, animali, voto); campi obbligatori spiegati in testo e marcati `required="required"`; esempi e requisiti sotto i campi (`aria-describedby`); `autocomplete` corretti; errori server ripresentati accanto al campo con i valori già inseriti e riepilogo in cima con link ai campi.
- Nessuna informazione solo col colore (stati delle prenotazioni con testo); voti in testo; numeri semplici.
- Bersagli toccabili ampi; zoom al 200% e larghezza 320 px senza scorrimento orizzontale.
- Nessun CAPTCHA: campo trappola nascosto nella registrazione.
- ARIA solo dove HTML non basta.

---

## 9. SEO (solo scelte di base; i testi li scrive il gruppo)

- `title` unico generato dai dati (es. "House sitting e pet sitter a Bologna - Home Pals", al massimo 55 caratteri), `description` unica sotto i 145 caratteri e `keywords` specifiche per ogni pagina.
- `noindex, nofollow` su accesso, registrazione, area personale, form e admin.
- Ricerca in GET (URL indicizzabili e salvabili), breadcrumb, menu come lista di link, 404 vera, nomi di file e URL leggibili.
- Codice valido ovunque, miniature di 640 px nelle schede, `loading="lazy"` su tutte tranne la prima, CSS e JS in un file ciascuno.
- `doc/analisi_seo.txt`: utenti, ricerche tipiche ("pet sitter a domicilio Padova", "chi accudisce il gatto in vacanza", "house sitting Italia"), mappa parole chiave → pagine. Il canonical c'è solo sull'elenco degli annunci, perché i filtri creano più indirizzi per la stessa pagina: è completo se `url_sito` è compilato in `config.php`, altrimenti relativo. Niente sitemap o Open Graph: richiedono URL assoluti, in conflitto con i link relativi richiesti (motivato in relazione).

---

## 10. Sicurezza e validazione

- Prepared statement in ogni query; `htmlspecialchars` su ogni valore stampato; `filter_input` per gli id; modifiche solo via POST con token CSRF.
- `password_hash`/`password_verify`; `session_regenerate_id` al login; nome di sessione dedicato (su tecweb il dominio è condiviso); logout completo.
- Permessi verificati lato server: si modifica solo ciò che è proprio, l'admin tutto.
- Upload: solo JPEG/PNG/WebP verificati con `finfo`, massimo 2 MB, nome casuale, cartella dedicata.
- `display_errors` spento in produzione, errori nel log, messaggi chiari all'utente.

Regole condivise client/server (estratto):

| Campo | Regola |
| --- | --- |
| username | 3-30 caratteri, lettere, cifre, `.` `_` `-` |
| nome visualizzato, città | 2-50 caratteri, lettere di qualunque alfabeto (`\p{L}`), spazi, apostrofo, trattino |
| email | formato email |
| password (registrazione) | almeno 8 caratteri con una lettera e una cifra, dichiarato prima del campo (gli account di prova `admin`/`user` sono inseriti da SQL) |
| titolo annuncio | 5-80 caratteri, non solo spazi |
| descrizione | 20-2000 caratteri |
| date | data valida, inizio ≥ oggi, fine ≥ inizio, durata massima un anno |
| foto + testo alternativo | formato e dimensione; alt 5-150 caratteri obbligatorio se c'è il file |
| messaggio prenotazione, testo recensione | 10-1000 caratteri |
| voto | intero 1-5 |
| liste (tipo, specie, servizi, animali) | id esistenti; animali solo del proprietario |

---

## 11. Dati di prova

`admin`, `user` e altri 6 utenti; circa 12 annunci in città diverse con stati diversi (disponibili, assegnate, concluse); 15 animali; prenotazioni in ogni stato; recensioni in entrambe le direzioni (anche `user` ne ha come host e come pet sitter). Le foto vengono da Wikimedia Commons, tutte in pubblico dominio o con licenza CC BY / CC BY-SA, ritagliate e ridimensionate; autori e licenze sono nella pagina `crediti.php`.

---

## 12. Test e verifica

- Validatore W3C Nu su tutte le pagine e in tutti gli stati (vuoto, errori, messaggi), in locale con `vnu.jar` (Java è installato).
- Validatore CSS W3C.
- Navigazione solo tastiera; prova con screen reader (NVDA); zoom 200%; larghezza 320 px; senza CSS; senza JS; senza immagini; stampa; modalità scura; movimento ridotto.
- Strumento automatico (axe o WAVE) e Lighthouse, con punteggi in relazione.
- Script di controllo dei contrasti della palette.
- Test funzionali di ogni CRUD e dei permessi (provare a modificare dati altrui, id inesistenti, POST senza token).
- Browser: Chrome, Firefox, Edge, Safari (iOS se disponibile).

---

## 13. Installazione e consegna

- `README.md`: guida XAMPP per Windows (avvio Apache e MySQL, import di `struttura.sql` poi `popolamento.sql` da phpMyAdmin, copia di `config.example.php` in `config.php`, URL locale).
- Tecweb: copia di `src/` in `public_html/`, `config.php` con login e password del file nella home, import del DB, permessi (cartelle 755, file 644, `assets/upload/` scrivibile dal server).
- Script per creare lo ZIP di consegna: sorgenti, dump del DB, relazione PDF, guida all'installazione.

---

## 14. Relazione (scaletta)

Prima pagina: nomi, email del referente, indirizzo del sito, credenziali `admin`/`admin` e `user`/`user`.
1. Introduzione e analisi (classi di utenti, obiettivi, ricerche sui motori di ricerca)
2. Progettazione (mappa del sito, schemi organizzativi, database e schema ER, convenzioni)
3. Realizzazione (struttura, HTML, CSS e palette, JS, PHP, sicurezza)
4. Accessibilità (scelte e punti WCAG coperti)
5. SEO (azioni per il ranking)
6. Test (strumenti, esiti, dispositivi)
7. Ruoli dei componenti del gruppo
8. Installazione

---

## 15. Ordine di lavoro

| Fase | Contenuto |
| --- | --- |
| 1 | Configurazione, schema DB, dati di prova, fix `.gitignore` |
| 2 | Librerie PHP (db, template, sessione, validazione, utilità), scheletro di pagina, base CSS con palette, base JS |
| 3 | Pagine pubbliche: home, annunci con ricerca, annuncio, animale, profilo, come funziona, accessibilità, 404 |
| 4 | Registrazione, accesso, uscita, modifica ed eliminazione profilo |
| 5 | CRUD annunci con foto, CRUD animali, pagina di conferma eliminazione |
| 6 | Prenotazioni e area personale |
| 7 | Recensioni e medie sui profili |
| 8 | Amministrazione |
| 9 | Stampa, modalità scura, meta per pagina, stati vuoti ed errori |
| 10 | Verifica completa (sezione 12) e correzioni |
| 11 | README, istruzioni tecweb, ZIP, bozza tecnica della relazione |

Proposta di divisione nel gruppo per funzionalità verticali (ognuno tocca HTML, CSS, JS e PHP): annunci e ricerca; account e profilo; prenotazioni e recensioni; amministrazione, test e relazione.
