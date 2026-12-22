/*
 * Home Pals - comportamento lato client (miglioramento progressivo).
 * Il sito funziona anche senza questo file: i form vengono comunque controllati dal PHP
 * con le stesse regole, che qui si leggono dagli attributi dei campi.
 */
"use strict";

(function () {
    // Requisiti minimi: se il browser non li soddisfa resta la versione di base.
    if (!("querySelector" in document && "addEventListener" in window && "classList" in document.documentElement)) {
        return;
    }
    document.documentElement.classList.add("js");

    /* ---------- Tema chiaro o scuro ----------
     * Lo script è nell'head: il tema scelto in una visita precedente si applica
     * prima che la pagina venga disegnata, senza lampi di colore. */
    const CHIAVE_TEMA = "homepals-tema";
    const sistemaScuro = window.matchMedia ? window.matchMedia("(prefers-color-scheme: dark)") : null;

    // localStorage può mancare o essere bloccato (navigazione privata): in quel caso vale il sistema.
    function temaSalvato() {
        try {
            const tema = window.localStorage.getItem(CHIAVE_TEMA);
            return tema === "chiaro" || tema === "scuro" ? tema : null;
        } catch (errore) {
            return null;
        }
    }

    function salvaTema(tema) {
        try {
            window.localStorage.setItem(CHIAVE_TEMA, tema);
        } catch (errore) {
            // La scelta vale comunque fino al cambio di pagina.
        }
    }

    function temaAttuale() {
        const scelto = document.documentElement.getAttribute("data-tema");
        if (scelto) {
            return scelto;
        }
        return sistemaScuro && sistemaScuro.matches ? "scuro" : "chiaro";
    }

    if (temaSalvato()) {
        document.documentElement.setAttribute("data-tema", temaSalvato());
    }

    // Lunghezza in caratteri reali (come mb_strlen in PHP), non in unità UTF-16.
    function lunghezza(valore) {
        return Array.from(valore).length;
    }

    /* ---------- Menu a scomparsa sugli schermi piccoli ---------- */
    function preparaMenu() {
        const menu = document.getElementById("menu");
        if (!menu) {
            return;
        }
        const pulsante = document.createElement("button");
        pulsante.type = "button";
        pulsante.className = "pulsante pulsante-secondario menu-pulsante";
        pulsante.setAttribute("aria-controls", "menu");
        pulsante.setAttribute("aria-expanded", "false");
        const icona = document.createElement("span");
        icona.className = "menu-pulsante-icona";
        icona.setAttribute("aria-hidden", "true");
        pulsante.appendChild(icona);
        pulsante.appendChild(document.createTextNode("Menu"));
        menu.parentNode.insertBefore(pulsante, menu);
        menu.classList.add("menu-chiuso");

        function imposta(aperto) {
            menu.classList.toggle("menu-chiuso", !aperto);
            pulsante.setAttribute("aria-expanded", aperto ? "true" : "false");
        }

        pulsante.addEventListener("click", function () {
            imposta(pulsante.getAttribute("aria-expanded") !== "true");
        });
        document.addEventListener("keydown", function (evento) {
            if (evento.key === "Escape" && pulsante.getAttribute("aria-expanded") === "true") {
                imposta(false);
                pulsante.focus();
            }
        });
    }

    /* ---------- Filtri a scomparsa sugli schermi piccoli ----------
     * Così su telefono i risultati si vedono subito. Se c'è un errore da correggere restano aperti. */
    function preparaFiltri() {
        const campi = document.getElementById("campi-filtri");
        if (!campi) {
            return;
        }
        const pulsante = document.createElement("button");
        pulsante.type = "button";
        pulsante.className = "pulsante pulsante-secondario filtri-pulsante";
        pulsante.setAttribute("aria-controls", "campi-filtri");
        pulsante.textContent = "Scegli i filtri";

        function imposta(aperto) {
            campi.classList.toggle("filtri-chiusi", !aperto);
            pulsante.setAttribute("aria-expanded", aperto ? "true" : "false");
        }

        pulsante.addEventListener("click", function () {
            imposta(pulsante.getAttribute("aria-expanded") !== "true");
        });
        imposta(campi.querySelector("[aria-invalid='true']") !== null);
        campi.parentNode.insertBefore(pulsante, campi);
    }

    // Pulsante nel menu, dopo le voci dell'account: l'etichetta dice cosa succede al clic.
    function preparaPulsanteTema() {
        const elenco = document.querySelector(".menu-account");
        if (!elenco) {
            return;
        }
        const voce = document.createElement("li");
        const pulsante = document.createElement("button");
        pulsante.type = "button";
        pulsante.className = "pulsante-link pulsante-tema";
        // "Passa al" è letto solo dagli screen reader.
        const azione = document.createElement("span");
        azione.className = "aiuti";
        azione.textContent = "Passa al ";
        const etichetta = document.createElement("span");
        pulsante.appendChild(azione);
        pulsante.appendChild(etichetta);
        const annuncio = document.createElement("span");
        annuncio.className = "aiuti";
        annuncio.setAttribute("aria-live", "polite");
        voce.appendChild(pulsante);
        voce.appendChild(annuncio);
        elenco.appendChild(voce);

        function aggiorna() {
            const scuro = temaAttuale() === "scuro";
            etichetta.textContent = scuro ? "Tema chiaro" : "Tema scuro";
            pulsante.classList.toggle("tema-scuro-attivo", scuro);
        }

        pulsante.addEventListener("click", function () {
            const nuovo = temaAttuale() === "scuro" ? "chiaro" : "scuro";
            document.documentElement.setAttribute("data-tema", nuovo);
            salvaTema(nuovo);
            aggiorna();
            annuncio.textContent = nuovo === "scuro" ? "Tema scuro attivato" : "Tema chiaro attivato";
        });

        // Se l'utente non ha mai scelto, il pulsante segue i cambi del sistema operativo.
        if (sistemaScuro && sistemaScuro.addEventListener) {
            sistemaScuro.addEventListener("change", aggiorna);
        }
        aggiorna();
    }

    /* ---------- Validazione dei form ---------- */
    // Restituisce il messaggio di errore del campo, oppure una stringa vuota.
    // I testi sono negli attributi data-msg-* dei campi: si cambiano senza toccare lo script.
    // La lunghezza massima la fa già rispettare il browser (maxlength).
    function controlla(campo) {
        const dati = campo.dataset;

        if (campo.type === "file") {
            const file = campo.files && campo.files[0];
            if (!file) {
                return dati.obbligatorio === "si" ? dati.msgRequired : "";
            }
            if (file.size > Number(dati.maxByte)) {
                return dati.msgPeso;
            }
            return campo.accept.split(",").indexOf(file.type) === -1 ? dati.msgInvalid : "";
        }

        // La descrizione di una foto da rimuovere non va controllata.
        const salvo = dati.salvoSe && document.getElementById(dati.salvoSe);
        if (salvo && salvo.checked) {
            return "";
        }

        const valore = campo.value.trim();
        if (valore === "") {
            const condizione = dati.obbligatorioSe && document.getElementById(dati.obbligatorioSe);
            const richiesto = campo.required || Boolean(condizione && condizione.files && condizione.files.length > 0);
            return richiesto ? dati.msgRequired : "";
        }
        if (lunghezza(valore) < Number(campo.getAttribute("minlength"))) {
            return dati.msgLunghezza;
        }
        if (!formatoValido(campo, valore)) {
            return dati.msgInvalid;
        }
        const inizio = dati.dopo && document.getElementById(dati.dopo);
        if (!inizio || !inizio.value) {
            return "";
        }
        const notti = (Date.parse(valore) - Date.parse(inizio.value)) / 86400000;
        if (notti < 0) {
            return dati.msgDopo;
        }
        return notti > Number(dati.maxNotti) ? dati.msgDurata : "";
    }

    function formatoValido(campo, valore) {
        if (campo.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valore)) {
            return false;
        }
        if (campo.pattern && !new RegExp("^(?:" + campo.pattern + ")$", "u").test(valore)) {
            return false;
        }
        if (campo.type === "date" && campo.min && valore < campo.min) {
            return false;
        }
        if (campo.type === "number") {
            const numero = Number(valore);
            return Number.isInteger(numero) && numero >= Number(campo.min) && numero <= Number(campo.max);
        }
        const altro = campo.dataset.uguale && document.getElementById(campo.dataset.uguale);
        return !altro || altro.value === campo.value;
    }

    // Gruppo di radio obbligatorio: il messaggio è sul fieldset.
    function controllaGruppo(gruppo) {
        return gruppo.querySelector("input:checked") ? "" : gruppo.dataset.msgRequired;
    }

    function mostraErrore(campo, messaggio, idErrore) {
        const contenitore = document.getElementById(idErrore);
        if (contenitore) {
            contenitore.textContent = messaggio;
        }
        campo.setAttribute("aria-invalid", messaggio ? "true" : "false");
    }

    function campiDi(form) {
        return Array.from(form.querySelectorAll("input, select, textarea")).filter(function (campo) {
            return campo.id && campo.type !== "hidden" && campo.type !== "radio" && campo.type !== "checkbox"
                && !campo.closest(".campo-trappola");
        });
    }

    function aggiornaRiepilogo(form, errori) {
        const riepilogo = form.querySelector(".riepilogo-errori");
        if (!riepilogo) {
            return;
        }
        while (riepilogo.firstChild) {
            riepilogo.removeChild(riepilogo.firstChild);
        }
        if (errori.length === 0) {
            return;
        }
        const titolo = document.createElement("p");
        titolo.className = "riepilogo-titolo";
        titolo.textContent = errori.length === 1
            ? "C'è un campo da correggere:"
            : "Ci sono " + errori.length + " campi da correggere:";
        const elenco = document.createElement("ul");
        errori.forEach(function (errore) {
            const voce = document.createElement("li");
            const link = document.createElement("a");
            link.href = "#" + errore.id;
            link.textContent = errore.messaggio;
            voce.appendChild(link);
            elenco.appendChild(voce);
        });
        riepilogo.appendChild(titolo);
        riepilogo.appendChild(elenco);
        riepilogo.focus();
    }

    function preparaForm(form) {
        // Con il JavaScript attivo i messaggi del browser lasciano il posto ai nostri, accanto ai campi.
        form.noValidate = true;

        form.addEventListener("submit", function (evento) {
            const errori = [];
            form.querySelectorAll("fieldset[data-msg-required]").forEach(function (gruppo) {
                const messaggio = controllaGruppo(gruppo);
                const primo = gruppo.querySelector("input");
                const contenitore = document.getElementById("errore-" + gruppo.id);
                if (contenitore) {
                    contenitore.textContent = messaggio;
                }
                if (messaggio && primo) {
                    errori.push({ id: primo.id, messaggio: messaggio });
                }
            });
            campiDi(form).forEach(function (campo) {
                const messaggio = controlla(campo);
                mostraErrore(campo, messaggio, "errore-" + campo.id);
                if (messaggio) {
                    errori.push({ id: campo.id, messaggio: messaggio });
                }
            });
            if (errori.length > 0) {
                evento.preventDefault();
                aggiornaRiepilogo(form, errori);
            }
        });

        // Se si esce dal campo premendo un pulsante o un link, il messaggio cambia solo dopo il clic:
        // cambiandolo subito la pagina si sposterebbe e il clic andrebbe a vuoto.
        let clicInCorso = false;
        let daControllare = null;

        function controllaUscita(campo) {
            mostraErrore(campo, controlla(campo), "errore-" + campo.id);
        }

        document.addEventListener("mousedown", function (evento) {
            clicInCorso = evento.target.closest("a, button, input[type='submit']") !== null;
        });
        document.addEventListener("mouseup", function () {
            clicInCorso = false;
            if (daControllare) {
                window.setTimeout(controllaUscita, 0, daControllare);
                daControllare = null;
            }
        });

        // Controllo all'uscita dal campo, solo dopo che l'utente l'ha modificato.
        form.addEventListener("change", function (evento) {
            const campo = evento.target;
            if (!campo.id || campiDi(form).indexOf(campo) === -1) {
                return;
            }
            if (clicInCorso) {
                daControllare = campo;
            } else {
                controllaUscita(campo);
            }
        });
    }

    /* ---------- Contatore di caratteri per le aree di testo ---------- */
    function preparaContatore(area) {
        const max = Number(area.getAttribute("maxlength"));
        const visibile = document.createElement("span");
        visibile.className = "contatore";
        visibile.setAttribute("aria-hidden", "true");
        // Lo screen reader viene avvisato solo quando lo spazio sta per finire.
        const annuncio = document.createElement("span");
        annuncio.className = "aiuti";
        annuncio.setAttribute("aria-live", "polite");
        area.parentNode.insertBefore(visibile, area.nextSibling);
        area.parentNode.insertBefore(annuncio, visibile.nextSibling);
        let ultimaSoglia = null;

        function aggiorna() {
            const restanti = max - lunghezza(area.value);
            visibile.textContent = restanti === 1 ? "Resta 1 carattere" : "Restano " + restanti + " caratteri";
            const soglia = restanti <= 0 ? 0 : (restanti <= 20 ? 20 : null);
            if (soglia !== ultimaSoglia) {
                annuncio.textContent = soglia === null ? "" : visibile.textContent;
                ultimaSoglia = soglia;
            }
        }
        area.addEventListener("input", aggiorna);
        aggiorna();
    }

    /* ---------- Mostra o nascondi la password ---------- */
    function preparaMostraPassword(campo) {
        const pulsante = document.createElement("button");
        pulsante.type = "button";
        pulsante.className = "mostra-password";
        pulsante.setAttribute("aria-pressed", "false");
        pulsante.textContent = "Mostra password";
        pulsante.addEventListener("click", function () {
            const visibile = campo.type === "password";
            campo.type = visibile ? "text" : "password";
            pulsante.setAttribute("aria-pressed", visibile ? "true" : "false");
        });
        // Dopo il messaggio d'errore, così l'errore resta subito sotto il campo.
        const errore = document.getElementById("errore-" + campo.id);
        const riferimento = errore && errore.parentNode === campo.parentNode ? errore : campo;
        campo.parentNode.insertBefore(pulsante, riferimento.nextSibling);
    }

    /* ---------- La data di fine non può precedere quella di inizio ---------- */
    function collegaDate(fine) {
        const inizio = document.getElementById(fine.dataset.dopo);
        if (!inizio) {
            return;
        }
        function aggiorna() {
            if (inizio.value) {
                fine.min = inizio.value;
            }
        }
        inizio.addEventListener("change", aggiorna);
        aggiorna();
    }

    document.addEventListener("DOMContentLoaded", function () {
        // Per prima cosa: anche se qualcosa va storto più avanti, il menu resta raggiungibile.
        document.documentElement.classList.add("js-pronto");
        preparaMenu();
        preparaFiltri();
        preparaPulsanteTema();
        document.querySelectorAll("form.modulo").forEach(preparaForm);
        document.querySelectorAll("textarea[maxlength]").forEach(preparaContatore);
        document.querySelectorAll("input[type='password'][data-mostra]").forEach(preparaMostraPassword);
        document.querySelectorAll("input[type='date'][data-dopo]").forEach(collegaDate);
    });
}());
