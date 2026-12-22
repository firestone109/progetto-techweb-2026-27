# Validazione

Esito del 21 dicembre 2026, dopo le modifiche per la SEO e per la velocità dell'elenco annunci. HTML, CSS, sintassi XML, contrasti, accessibilità automatica e link ripetuti il 22 dicembre, con gli stessi esiti. Gli stessi dati sono nella sezione Test della relazione.

| Controllo | Strumento | Pagine | Esito |
| --- | --- | --- | --- |
| HTML5 | W3C Nu validator 26.12.17 (`vnu.jar`, in locale) | 54 | 0 errori, 0 avvisi |
| CSS | W3C Nu validator, modalità `--css` | `style.css`, `print.css` | 0 errori |
| Sintassi XML | `doc/strumenti/controlla-xml.php` (libxml) | 54 | tutte ben formate, un solo `h1`, nessun id duplicato, nessuna `img` senza `alt` |
| Riflusso e spaziatura del testo | prova nel browser a 320, 768 e 1280 px, con e senza la spaziatura del criterio 1.4.12 (interlinea 1,5, spaziatura lettere 0,12 em, parole 0,16 em, paragrafi 2 em) | 18 pagine pubbliche | nessuno scorrimento orizzontale, nessun testo tagliato |
| Contrasti | `doc/strumenti/contrasti.js` | palette chiara e scura | tutte le coppie sopra soglia (vedi `contrasti.md`) |
| Accessibilità automatica | axe-core, tema chiaro e scuro, 320 e 1280 px, visitatore e `user` | 21 | 84 prove, 0 problemi |
| Ingrandimento al 200% | larghezza utile dimezzata (640 px), Chrome 159 | 15 | nessuno scorrimento orizzontale |
| Ordine di Tab | prova automatica in Chrome 159 | 15 | ogni elemento attivo raggiunto con focus visibile, nessun blocco |
| Permessi | 25 richieste non consentite (visitatore, dati altrui, id inesistenti, senza token) | - | codici 400, 401, 403, 404 e 405 corretti, nessun dato modificato |
| Dati anomali | circa 900 richieste automatiche (visitatore, `user`, `admin`): elenchi al posto di testi, byte non UTF-8, numeri e date impossibili, codice HTML; MariaDB in modalità rigorosa | 12 pagine e 7 moduli | 3 cause di errore 500 trovate e corrette il 22 dicembre 2026, nessun errore nella ripetizione |
| Leggibilità | indice Gulpease | 7 | da 60 (Accessibilità) a 86 (annuncio) |
| SEO e link interni | scansione automatica | 61 indirizzi | titoli entro 55 e descrizioni entro 145 caratteri, nessun doppione indicizzabile, 0 link rotti, al massimo 4 clic dalla home |

## Lighthouse (telefono simulato, connessione lenta)

| Pagina | Prestazioni | Accessibilità | Buone pratiche | SEO | LCP |
| --- | --- | --- | --- | --- | --- |
| `index.php` | 100 | 100 | 100 | 100 | 1,3 s |
| `annunci.php` | 94 | 100 | 100 | 100 | 3,0 s |
| `annuncio.php?id=1` | 98 | 100 | 100 | 100 | 2,3 s |
| `come-funziona.php` | 100 | 100 | 100 | 100 | 1,2 s |

Il 100 della SEO su `annunci.php` richiede `url_sito` compilato in `php/config.php`: se è vuoto il canonical è relativo e Lighthouse dà 92.

Prima delle miniature e dei filtri già chiusi, `annunci.php` aveva 81 di prestazioni, foto principale dopo 5,0 s e 1.332 KB; ora 94, 3,0 s e 632 KB (mediana di tre misure alternate).

**Solo stili del browser** (senza CSS), provata su home, elenco, registrazione e 404: contenuti in ordine, nessun numero doppio, nessuno scorrimento orizzontale.

**Da provare su un iPhone:** i campi data di home, filtri e inserimento annuncio non devono uscire dal riquadro. La correzione segue il difetto WebKit 301648, che non si può riprodurre con Chrome.

**Miniature**, provate con `gd` ed `exif` attivi: foto ruotate dal telefono, PNG e WebP trasparenti, foto piccola, foto oltre 16 milioni di pixel, caricamento ed eliminazione dal sito. Senza `gd` le schede usano la foto originale.

**Da provare sul server:** `php/config.php` e `html/pages/home.html` devono mostrare la nostra pagina 404. Lo fa `.htaccess`, che il server integrato di PHP ignora: la prova in locale è stata fatta con l'Apache di XAMPP, con il sito in una sottocartella e con un indirizzo del tipo `/~gruppo`. Senza `mod_rewrite` le cartelle restano chiuse con il 403 di Apache.

**Stampa**, provata salvando in PDF da Chrome 14 pagine in formato A4 (home, elenco, annuncio, animale, profilo, testi, moduli, area personale, amministrazione, 404), più una prova in A5 e una con il tema scuro: nessuna colonna tagliata, nessun titolo o piede da solo in una pagina.

Le 54 pagine sono quelle salvate dallo script `salva-pagine.sh`. Coprono ogni pagina del sito nei vari stati: visitatore, `user`, `admin`, form con errori lato server, messaggio di conferma dopo un salvataggio, pagine 401, 403 e 404.

Il validatore segnala solo note di tipo "Info" sulla barra finale degli elementi vuoti (`<br />`, `<img ... />`): è la sintassi XML richiesta dalle specifiche del progetto, non un errore.

## Come ripetere i controlli

Con il sito avviato in locale su `http://localhost:8080` e il database appena importato:

```bash
bash doc/strumenti/salva-pagine.sh pagine-salvate
java -jar vnu.jar --format gnu --filterpattern ".*Trailing slash on void elements.*" pagine-salvate/*.html
java -jar vnu.jar --css src/css/style.css src/css/print.css
php doc/strumenti/controlla-xml.php pagine-salvate
```

`vnu.jar` si scarica da https://github.com/validator/validator/releases (richiede Java). Lo script crea una prenotazione di prova: reimportare poi `db/struttura.sql` e `db/popolamento.sql`.
