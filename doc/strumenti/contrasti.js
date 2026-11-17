const temi = {
  chiaro: { sfondo:'#FFFFFF', tenue:'#EAF8FB', campo:'#F3FAFC', superficie:'#FFFFFF', testo:'#0F2A30', testoTenue:'#4B6369', bordoCampo:'#5E7C83',
    primario:'#5AD1E5', suPrimario:'#0F2A30', primarioChiaro:'#A1E4F1', accento:'#FFBAB4', suAccento:'#0F2A30', accentoChiaro:'#FFF1EF', accentoTesto:'#9A4239',
    evidenza:'#17707E', chip:'#FFF1EF', chipTesto:'#0F2A30', scuro:'#0F2A30', suScuro:'#FFFFFF', invitoScuro:'#0F2A30', suInvitoScuro:'#FFFFFF', sopraInvito:'#FFBAB4',
    link:'#1B6F9A', visitato:'#2E0A3F', focus:'#0F2A30', errore:'#B3261E', erroreSfondo:'#FDECEA', successo:'#1E6B3A', successoSfondo:'#E6F4EA' },
  scuro: { sfondo:'#0B1B1F', tenue:'#0F2328', campo:'#18363D', superficie:'#11272C', testo:'#EAF7F9', testoTenue:'#A9C3C8', bordoCampo:'#7E9CA2',
    primario:'#5AD1E5', suPrimario:'#0B1B1F', primarioChiaro:'#1C4A53', accento:'#FFBAB4', suAccento:'#0B1B1F', accentoChiaro:'#2B1B1E', accentoTesto:'#FFBAB4',
    evidenza:'#5AD1E5', chip:'#2B1B1E', chipTesto:'#FFDAD6', scuro:'#EAF7F9', suScuro:'#0B1B1F', invitoScuro:'#163238', suInvitoScuro:'#EAF7F9', sopraInvito:'#FFBAB4',
    link:'#1498B3', visitato:'#FBEDFF', focus:'#5AD1E5', errore:'#FFB4AB', erroreSfondo:'#3A1D1B', successo:'#8FD9A8', successoSfondo:'#12301F' }
};
const lum = h => { const c = [1,3,5].map(i => parseInt(h.substr(i,2),16)/255).map(v => v <= 0.03928 ? v/12.92 : ((v+0.055)/1.055)**2.4); return 0.2126*c[0]+0.7152*c[1]+0.0722*c[2]; };
const rapporto = (a,b) => { const [x,y] = [lum(a),lum(b)].sort((p,q)=>q-p); return (x+0.05)/(y+0.05); };
// [primo piano, sfondo, soglia, descrizione]
const coppie = [
  ['testo','sfondo',4.5,'testo normale'], ['testo','tenue',4.5,'testo su fascia tenue'], ['testo','superficie',4.5,'testo su card'], ['testo','campo',4.5,'testo nei campi'],
  ['testoTenue','sfondo',4.5,'testo secondario'], ['testoTenue','tenue',4.5,'testo secondario su fascia'], ['testoTenue','superficie',4.5,'testo secondario su card'], ['testoTenue','campo',4.5,'segnaposto nei campi'],
  ['suPrimario','primario',4.5,'pulsante primario'], ['suScuro','scuro',4.5,'pulsante scuro'], ['suAccento','accento',4.5,'evidenza "Pal" e numeri'],
  ['testo','primarioChiaro',4.5,'testo su azzurro chiaro'], ['chipTesto','chip',4.5,'etichette animali'], ['accentoTesto','superficie',4.5,'stelle delle recensioni'],
  ['evidenza','sfondo',4.5,'sopratitoli'], ['evidenza','tenue',4.5,'sopratitoli su fascia'], ['suInvitoScuro','invitoScuro',4.5,'riquadro invito scuro'], ['sopraInvito','invitoScuro',4.5,'sopratitolo invito scuro'],
  ['link','sfondo',4.5,'link'], ['link','tenue',4.5,'link su fascia'], ['link','superficie',4.5,'link su card e riquadri'],
  ['visitato','sfondo',4.5,'link visitati'], ['visitato','tenue',4.5,'link visitati su fascia'], ['visitato','superficie',4.5,'link visitati su card e riquadri'],
  ['visitato','link',3,'link visitati contro non visitati'],
  ['errore','sfondo',4.5,'messaggi di errore'], ['errore','erroreSfondo',4.5,'riquadro errori'], ['errore','superficie',4.5,'errori nei form'], ['successo','successoSfondo',4.5,'messaggi di conferma'], ['successo','superficie',4.5,'stato confermato'],
  ['bordoCampo','campo',3,'bordo dei campi'], ['bordoCampo','sfondo',3,'bordo dei campi su pagina'], ['focus','sfondo',3,'indicatore di focus'], ['focus','tenue',3,'focus su fascia']
];
let righe = ['| Coppia | Uso | Chiaro | Scuro | Minimo |', '| --- | --- | --- | --- | --- |'], ko = 0;
for (const [a,b,s,d] of coppie) {
  const r = Object.values(temi).map(t => rapporto(t[a], t[b]));
  r.forEach(v => { if (v < s) ko++; });
  righe.push(`| ${a} / ${b} | ${d} | ${r[0].toFixed(2)}:1${r[0]<s?' NO':''} | ${r[1].toFixed(2)}:1${r[1]<s?' NO':''} | ${s}:1 |`);
}
console.log(righe.join('\n')); console.log('Coppie sotto soglia: ' + ko);
