<?php
// Cambia lo stato di una prenotazione: l'host conferma o rifiuta, il pet sitter annulla. Solo POST.

require_once __DIR__ . '/php/avvio.php';

richiedi_post();
$utente = richiedi_login();
$id = intero_da_post('id');
$azione = testo_post('azione');
$prenotazione = $id === null ? null : prenotazione_per_id($id);
if ($prenotazione === null) {
    errore_http(404);
}

$e_host = (int) $prenotazione['host_id'] === (int) $utente['id'];
$e_ospite = (int) $prenotazione['ospite_id'] === (int) $utente['id'];
$non_iniziata = $prenotazione['data_inizio'] > oggi();

if (($azione === 'conferma' || $azione === 'rifiuta') && $e_host) {
    // Si risponde solo a richieste in attesa di inserzioni non ancora assegnate né iniziate.
    $annuncio = annuncio_per_id((int) $prenotazione['annuncio_id']);
    if ($prenotazione['stato'] !== 'in_attesa' || $annuncio['stato'] !== 'disponibile') {
        imposta_messaggio('errore', 'Questa richiesta non può più essere modificata.');
    } elseif ($azione === 'conferma') {
        prenotazione_conferma($id, (int) $prenotazione['annuncio_id']);
        imposta_messaggio('successo', 'Richiesta confermata. Le altre richieste per la stessa inserzione sono state rifiutate.');
    } else {
        prenotazione_imposta_stato($id, 'rifiutata');
        imposta_messaggio('successo', 'Richiesta rifiutata.');
    }
    reindirizza('area-personale.php#richieste-ricevute');
}

if ($azione === 'annulla' && $e_ospite) {
    if (!in_array($prenotazione['stato'], ['in_attesa', 'confermata'], true) || !$non_iniziata) {
        imposta_messaggio('errore', 'Questa richiesta non può più essere annullata.');
    } else {
        prenotazione_imposta_stato($id, 'annullata');
        imposta_messaggio('successo', 'Richiesta annullata. Se era confermata, avvisa chi ti ospitava.');
    }
    reindirizza('area-personale.php#richieste-inviate');
}

errore_http(403);
