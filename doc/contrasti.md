# Contrasti della palette

Rapporti di contrasto (formula WCAG 2.2) tra i colori definiti in `src/css/style.css`, per il tema chiaro e per quello scuro. Soglie: 4,5:1 per il testo (criterio 1.4.3, livello AA), 3:1 per bordi dei campi e indicatore di focus (criterio 1.4.11).

Calcolati con lo script `doc/strumenti/contrasti.js` (`node doc/strumenti/contrasti.js`): se si cambia la palette, aggiornare i valori nello script e rieseguirlo.

| Coppia | Uso | Chiaro | Scuro | Minimo |
| --- | --- | --- | --- | --- |
| testo / sfondo | testo normale | 15.06:1 | 16.10:1 | 4.5:1 |
| testo / tenue | testo su fascia tenue | 13.86:1 | 14.85:1 | 4.5:1 |
| testo / superficie | testo su card | 15.06:1 | 12.39:1 | 4.5:1 |
| testo / campo | testo nei campi | 14.27:1 | 11.73:1 | 4.5:1 |
| testoTenue / sfondo | testo secondario | 6.39:1 | 9.51:1 | 4.5:1 |
| testoTenue / tenue | testo secondario su fascia | 5.88:1 | 8.77:1 | 4.5:1 |
| testoTenue / superficie | testo secondario su card | 6.39:1 | 7.32:1 | 4.5:1 |
| testoTenue / campo | segnaposto nei campi | 6.05:1 | 6.93:1 | 4.5:1 |
| suPrimario / primario | pulsante primario | 8.38:1 | 9.81:1 | 4.5:1 |
| suScuro / scuro | pulsante scuro | 15.06:1 | 16.10:1 | 4.5:1 |
| suAccento / accento | evidenza "Pal" e numeri | 9.28:1 | 10.86:1 | 4.5:1 |
| testo / primarioChiaro | testo su azzurro chiaro | 10.68:1 | 8.90:1 | 4.5:1 |
| chipTesto / chip | etichette animali | 13.69:1 | 12.71:1 | 4.5:1 |
| accentoTesto / superficie | stelle delle recensioni | 6.54:1 | 8.36:1 | 4.5:1 |
| evidenza / sfondo | sopratitoli | 5.74:1 | 9.81:1 | 4.5:1 |
| evidenza / tenue | sopratitoli su fascia | 5.28:1 | 9.05:1 | 4.5:1 |
| suInvitoScuro / invitoScuro | riquadro invito scuro | 15.06:1 | 12.39:1 | 4.5:1 |
| sopraInvito / invitoScuro | sopratitolo invito scuro | 9.28:1 | 8.36:1 | 4.5:1 |
| link / sfondo | link | 15.06:1 | 16.10:1 | 4.5:1 |
| linkHover / sfondo | link al passaggio | 5.74:1 | 9.81:1 | 4.5:1 |
| visitato / sfondo | link visitati | 8.20:1 | 10.03:1 | 4.5:1 |
| visitato / tenue | link visitati su fascia | 7.54:1 | 9.25:1 | 4.5:1 |
| errore / sfondo | messaggi di errore | 6.54:1 | 10.39:1 | 4.5:1 |
| errore / erroreSfondo | riquadro errori | 5.72:1 | 9.02:1 | 4.5:1 |
| errore / superficie | errori nei form | 6.54:1 | 7.99:1 | 4.5:1 |
| successo / successoSfondo | messaggi di conferma | 5.74:1 | 8.62:1 | 4.5:1 |
| successo / superficie | stato confermato | 6.52:1 | 8.18:1 | 4.5:1 |
| bordoCampo / campo | bordo dei campi | 4.24:1 | 4.38:1 | 3:1 |
| bordoCampo / sfondo | bordo dei campi su pagina | 4.48:1 | 6.02:1 | 3:1 |
| focus / sfondo | indicatore di focus | 15.06:1 | 9.81:1 | 3:1 |
| focus / tenue | focus su fascia | 13.86:1 | 9.05:1 | 3:1 |
Coppie sotto soglia: 0

Note:



- L'indicatore di focus è un contorno di 3 px distanziato di 3 px dall'elemento: si trova sempre sullo sfondo della pagina, quindi il confronto rilevante è con lo sfondo.

- Il logo è escluso dal requisito di contrasto (eccezione per i logotipi del criterio 1.4.3); il nome del sito è comunque nel testo alternativo.

- Gli stati delle prenotazioni e delle inserzioni sono scritti in parole: il colore è solo un aiuto in più (criterio 1.4.1).
