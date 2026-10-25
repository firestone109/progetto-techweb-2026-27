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

    const MESSAGGI = {
        obbligatorio: "Compila il campo {etichetta}.",
        scelta: "Scegli un'opzione per il campo {etichetta}.",
        minimo: "{etichetta}: scrivi almeno {n} caratteri.",
        massimo: "{etichetta}: puoi scrivere al massimo {n} caratteri.",
        email: "{etichetta}: inserisci un indirizzo valido, per esempio nome@esempio.it.",
        data: "{etichetta}: inserisci una data valida.",
        dopo: "{etichetta}: deve essere uguale o successiva alla data di inizio.",
        numero: "{etichetta}: inserisci un numero intero da {min} a {max}.",
        uguale: "Le due password non coincidono.",
        fotoPeso: "La foto supera i 2 MB: scegline una più leggera.",
        fotoTipo: "La foto deve essere in formato JPEG, PNG o WebP."
    };

    function testo(chiave, valori) {
        return MESSAGGI[chiave].replace(/\{(\w+)\}/g, function (tutto, nome) {
            return valori[nome];
        });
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
        const annuncio = document.createElement("span");
        annuncio.className = "nascosto";
        annuncio.setAttribute("aria-live", "polite");
        voce.appendChild(pulsante);
        voce.appendChild(annuncio);
        elenco.appendChild(voce);

        function aggiorna() {
            const scuro = temaAttuale() === "scuro";
            pulsante.textContent = scuro ? "Tema chiaro" : "Tema scuro";
            pulsante.setAttribute("aria-label", scuro ? "Passa al tema chiaro" : "Passa al tema scuro");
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
    function etichettaDi(campo) {
        if (campo.dataset.etichetta) {
            return campo.dataset.etichetta;
        }
        const label = document.querySelector("label[for='" + campo.id + "']");
        if (!label) {
            return campo.name;
        }
        const copia = label.cloneNode(true);
        copia.querySelectorAll(".obbligatorio").forEach(function (nodo) {
            nodo.remove();
        });
        return copia.textContent.trim();
    }

    // Restituisce il messaggio di errore del campo, oppure una stringa vuota.
    function controlla(campo) {
        const etichetta = etichettaDi(campo);
        const valore = campo.type === "file" ? "" : campo.value.trim();

        if (campo.type === "file") {
            const file = campo.files && campo.files[0];
            if (!file) {
                return campo.required ? testo("obbligatorio", { etichetta: etichetta }) : "";
            }
            if (campo.dataset.maxByte && file.size > Number(campo.dataset.maxByte)) {
                return testo("fotoPeso", {});
            }
            if (campo.accept && campo.accept.split(",").indexOf(file.type) === -1) {
                return testo("fotoTipo", {});
            }
            return "";
        }

        const condizione = campo.dataset.obbligatorioSe && document.getElementById(campo.dataset.obbligatorioSe);
        const richiesto = campo.required || Boolean(condizione && condizione.files && condizione.files.length > 0);
        if (valore === "") {
            if (!richiesto) {
                return "";
            }
            return testo(campo.tagName === "SELECT" ? "scelta" : "obbligatorio", { etichetta: etichetta });
        }
        const min = Number(campo.getAttribute("minlength"));
        const max = Number(campo.getAttribute("maxlength"));
        if (min && lunghezza(valore) < min) {
            return testo("minimo", { etichetta: etichetta, n: min });
        }
        if (max && lunghezza(valore) > max) {
            return testo("massimo", { etichetta: etichetta, n: max });
        }
        if (campo.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valore)) {
            return testo("email", { etichetta: etichetta });
        }
        if (campo.pattern) {
            const regola = new RegExp("^(?:" + campo.pattern + ")$", "u");
            if (!regola.test(valore)) {
                return etichetta + ": " + campo.dataset.msgFormato;
            }
        }
        if (campo.type === "date") {
            if (!/^\d{4}-\d{2}-\d{2}$/.test(valore) || isNaN(Date.parse(valore))) {
                return testo("data", { etichetta: etichetta });
            }
            const inizio = campo.dataset.dopo && document.getElementById(campo.dataset.dopo);
            if (inizio && inizio.value && valore < inizio.value) {
                return testo("dopo", { etichetta: etichetta });
            }
            if (campo.min && campo.dataset.msgMin && valore < campo.min) {
                return etichetta + ": " + campo.dataset.msgMin;
            }
        }
        if (campo.type === "number") {
            const numero = Number(valore);
            if (!Number.isInteger(numero) || numero < Number(campo.min) || numero > Number(campo.max)) {
                return testo("numero", { etichetta: etichetta, min: campo.min, max: campo.max });
            }
        }
        const altro = campo.dataset.uguale && document.getElementById(campo.dataset.uguale);
        if (altro && altro.value !== campo.value) {
            return testo("uguale", {});
        }
        return "";
    }

    // Gruppo di radio obbligatorio (fieldset con data-obbligatorio).
    function controllaGruppo(gruppo) {
        const scelto = gruppo.querySelector("input:checked");
        if (scelto) {
            return "";
        }
        const legenda = gruppo.querySelector("legend");
        return testo("scelta", { etichetta: legenda ? legenda.textContent.replace("(obbligatorio)", "").trim() : "" });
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
            campiDi(form).forEach(function (campo) {
                const messaggio = controlla(campo);
                mostraErrore(campo, messaggio, "errore-" + campo.id);
                if (messaggio) {
                    errori.push({ id: campo.id, messaggio: messaggio });
                }
            });
            form.querySelectorAll("fieldset[data-obbligatorio]").forEach(function (gruppo) {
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
            if (errori.length > 0) {
                evento.preventDefault();
                aggiornaRiepilogo(form, errori);
            }
        });

        // Controllo all'uscita dal campo, solo dopo che l'utente l'ha modificato.
        form.addEventListener("change", function (evento) {
            const campo = evento.target;
            if (campo.id && campiDi(form).indexOf(campo) !== -1) {
                mostraErrore(campo, controlla(campo), "errore-" + campo.id);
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
        annuncio.className = "nascosto";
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
        preparaMenu();
        preparaPulsanteTema();
        document.querySelectorAll("form.modulo").forEach(preparaForm);
        document.querySelectorAll("textarea[maxlength]").forEach(preparaContatore);
        document.querySelectorAll("input[type='password'][data-mostra]").forEach(preparaMostraPassword);
        document.querySelectorAll("input[type='date'][data-dopo]").forEach(collegaDate);
    });
}());
