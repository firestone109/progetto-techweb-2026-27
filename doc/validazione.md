# Validazione

Esito del 17 novembre 2026, dopo le correzioni di accessibilità (link, pulsanti `input type="submit"`, descrizioni delle tabelle, testo nascosto senza `clip-path`), le foto con licenza aperta e la pagina dei crediti, da riportare nella sezione Test della relazione.

| Controllo | Strumento | Pagine | Esito |
| --- | --- | --- | --- |
| HTML5 | W3C Nu validator 26.11.9 (`vnu.jar`, in locale) | 51 | 0 errori, 0 avvisi |
| CSS | W3C Nu validator, modalità `--css` | `style.css`, `print.css` | 0 errori |
| Sintassi XML | `doc/strumenti/controlla-xml.php` (libxml) | 51 | tutte ben formate, un solo `h1`, nessun id duplicato, nessuna `img` senza `alt` |
| Riflusso e spaziatura del testo | prova nel browser a 320, 768 e 1280 px, con e senza la spaziatura del criterio 1.4.12 (interlinea 1,5, spaziatura lettere 0,12 em, parole 0,16 em, paragrafi 2 em) | 18 pagine pubbliche | nessuno scorrimento orizzontale, nessun testo tagliato |
| Contrasti | `doc/strumenti/contrasti.js` | palette chiara e scura | tutte le coppie sopra soglia (vedi `contrasti.md`) |

Le 51 pagine coprono ogni pagina del sito nei vari stati: visitatore, `user`, `admin`, form con errori lato server, messaggio di conferma dopo un salvataggio, pagine 403 e 404.

**Da rifare con `vnu.jar`:** dal 4 dicembre 2026 l'`header` ha `role="banner"`, come nelle slide. Il ruolo è già implicito, quindi il validatore dovrebbe dare un avviso per pagina (non un errore).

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
