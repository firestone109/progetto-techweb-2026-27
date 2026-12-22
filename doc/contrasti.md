# Contrasti della palette

Rapporti di contrasto (formula WCAG 2.2) tra i colori definiti in `src/css/style.css`, per il tema chiaro e per quello scuro. Soglie: 4,5:1 per il testo (criterio 1.4.3, livello AA), 3:1 per bordi dei campi e indicatore di focus (criterio 1.4.11).

Calcolati con lo script `doc/strumenti/contrasti.js` (`node doc/strumenti/contrasti.js`): se si cambia la palette, aggiornare i valori nello script e rieseguirlo.

| Coppia | Uso | Chiaro | Scuro | Minimo |
| --- | --- | --- | --- | --- |
| testo / sfondo | testo normale | 14.21:1 | 16.10:1 | 4.5:1 |
| testo / tenue | testo su fascia tenue | 13.86:1 | 14.85:1 | 4.5:1 |
| testo / superficie | testo su card | 14.83:1 | 14.20:1 | 4.5:1 |
| testo / campo | testo nei campi | 14.27:1 | 11.73:1 | 4.5:1 |
| testoTenue / sfondo | testo secondario | 6.03:1 | 9.51:1 | 4.5:1 |
| testoTenue / tenue | testo secondario su fascia | 5.88:1 | 8.77:1 | 4.5:1 |
| testoTenue / superficie | testo secondario su card | 6.29:1 | 8.39:1 | 4.5:1 |
| suPrimario / primario | pulsante primario | 8.38:1 | 9.81:1 | 4.5:1 |
| suScuro / scuro | pulsante scuro | 15.06:1 | 16.10:1 | 4.5:1 |
| suAccento / accento | evidenza "Pal" e numeri | 9.28:1 | 10.86:1 | 4.5:1 |
| testo / primarioChiaro | testo su azzurro chiaro | 10.68:1 | 8.90:1 | 4.5:1 |
| chipTesto / chip | etichette animali | 13.69:1 | 12.71:1 | 4.5:1 |
| accentoTesto / superficie | stelle delle recensioni | 6.43:1 | 9.58:1 | 4.5:1 |
| evidenza / sfondo | numero della pagina 404 | 5.42:1 | 9.81:1 | 4.5:1 |
| evidenza / tenue | titoli del piede | 5.28:1 | 9.05:1 | 4.5:1 |
| suInvitoScuro / invitoScuro | riquadro invito scuro | 15.06:1 | 12.39:1 | 4.5:1 |
| link / sfondo | link | 5.23:1 | 5.18:1 | 4.5:1 |
| link / tenue | link su fascia | 5.10:1 | 4.78:1 | 4.5:1 |
| link / superficie | link su card e riquadri | 5.46:1 | 4.57:1 | 4.5:1 |
| visitato / sfondo | link visitati | 16.09:1 | 15.67:1 | 4.5:1 |
| visitato / tenue | link visitati su fascia | 15.69:1 | 14.45:1 | 4.5:1 |
| visitato / superficie | link visitati su card e riquadri | 16.79:1 | 13.82:1 | 4.5:1 |
| visitato / link | link visitati contro non visitati | 3.08:1 | 3.02:1 | 3:1 |
| errore / sfondo | messaggi di errore | 6.17:1 | 10.39:1 | 4.5:1 |
| errore / erroreSfondo | riquadro errori | 5.72:1 | 9.02:1 | 4.5:1 |
| errore / superficie | errori nei form | 6.43:1 | 9.16:1 | 4.5:1 |
| successo / successoSfondo | messaggi di conferma | 5.74:1 | 8.62:1 | 4.5:1 |
| successo / superficie | stato confermato | 6.42:1 | 9.37:1 | 4.5:1 |
| bordoCampo / campo | bordo dei campi | 4.24:1 | 4.38:1 | 3:1 |
| bordoCampo / sfondo | bordo dei campi su pagina | 4.23:1 | 6.02:1 | 3:1 |
| focus / sfondo | indicatore di focus | 14.21:1 | 9.81:1 | 3:1 |
| focus / tenue | focus su fascia | 13.86:1 | 9.05:1 | 3:1 |
Coppie sotto soglia: 0

Note:

- Nel tema chiaro lo sfondo è panna e non bianco puro: il contrasto massimo affatica la vista, soprattutto a chi ha dislessia (slide 101 del corso).

- Link: tutti i link nel contenuto hanno lo stesso aspetto (colore proprio e sottolineatura). I link non visitati e quelli visitati contrastano almeno 4,5:1 con ogni sfondo su cui compaiono e almeno 3:1 tra loro. Il link non visitato non arriva a 3:1 con il testo normale (2,72:1 nel chiaro, 3,11:1 nello scuro): non serve, perché è sempre sottolineato (slide 111 del corso). Con uno sfondo così chiaro non si possono avere insieme tutti e tre i rapporti, per questo i link visitati hanno un colore vicino a quello del testo: sono quelli già letti. I link del menu principale e quelli con aspetto da pulsante sono componenti di navigazione a parte.

- L'indicatore di focus è un contorno di 3 px distanziato di 3 px dall'elemento: si trova sempre sullo sfondo della pagina, quindi il confronto rilevante è con lo sfondo.

- Il logo è escluso dal requisito di contrasto (eccezione per i logotipi del criterio 1.4.3); il nome del sito è comunque nel testo alternativo.

- Gli stati delle prenotazioni e degli annunci sono scritti in parole: il colore è solo un aiuto in più (criterio 1.4.1).
