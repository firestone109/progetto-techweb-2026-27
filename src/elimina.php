<?php
// Pagina di conferma unica per ogni eliminazione: GET mostra cosa succederà, POST elimina.
// I permessi si controllano qui, lato server, per ogni tipo di dato.

require_once __DIR__ . '/php/avvio.php';

$utente = richiedi_login();
$id_utente = (int) $utente['id'];
$admin = e_admin();
$tipo = testo_get('tipo');
$id = intero_da_get('id');

switch ($tipo) {
    case 'annuncio':
        $annuncio = $id === null ? null : annuncio_per_id($id);
        if ($annuncio === null) {
            errore_http(404);
        }
        // Un annuncio con un soggiorno confermato contiene recensioni di altre persone: solo l'admin lo elimina.
        if (!$admin && ((int) $annuncio['host_id'] !== $id_utente || $annuncio['assegnato'])) {
            errore_http(403);
        }
        $pagina = [
            'titolo'      => 'Eliminare l\'annuncio "' . $annuncio['titolo'] . '"?',
            'descrizione' => 'Annuncio a ' . $annuncio['citta'] . ', di ' . $annuncio['host_nome'] . '.',
            'conseguenze' => 'Verranno cancellate anche le foto, le richieste ricevute e le recensioni dei soggiorni collegati.',
            'pulsante'    => 'Sì, elimina l\'annuncio',
            'annulla'     => 'annuncio.php?id=' . $id,
        ];
        $elimina = fn () => annuncio_elimina($id);
        $ritorno = $admin && (int) $annuncio['host_id'] !== $id_utente ? 'admin.php#annunci' : 'area-personale.php#inserzioni';
        $fatto = 'Annuncio eliminato.';
        break;

    case 'animale':
        $animale = $id === null ? null : animale_per_id($id);
        if ($animale === null) {
            errore_http(404);
        }
        if (!$admin && (int) $animale['proprietario_id'] !== $id_utente) {
            errore_http(403);
        }
        $pagina = [
            'titolo'      => 'Eliminare la scheda di ' . $animale['nome'] . '?',
            'descrizione' => $animale['specie'] . ' di ' . $animale['proprietario_nome'] . '.',
            'conseguenze' => $animale['nome'] . ' verrà tolto da tutti gli annunci in cui compare.',
            'pulsante'    => 'Sì, elimina la scheda',
            'annulla'     => 'animale.php?id=' . $id,
        ];
        $elimina = fn () => animale_elimina($id);
        $ritorno = (int) $animale['proprietario_id'] === $id_utente ? 'area-personale.php#animali' : 'index.php';
        $fatto = 'Scheda eliminata.';
        break;

    case 'recensione':
        $recensione = $id === null ? null : recensione_per_id($id);
        if ($recensione === null) {
            errore_http(404);
        }
        if (!$admin && (int) $recensione['autore_id'] !== $id_utente) {
            errore_http(403);
        }
        $pagina = [
            'titolo'      => 'Eliminare la recensione per ' . $recensione['destinatario_nome'] . '?',
            'descrizione' => 'Recensione scritta da ' . $recensione['autore_nome'] . ' per il soggiorno "' . $recensione['titolo'] . '".',
            'conseguenze' => 'La recensione sparirà dal profilo di ' . $recensione['destinatario_nome'] . '.',
            'pulsante'    => 'Sì, elimina la recensione',
            'annulla'     => (int) $recensione['autore_id'] === $id_utente ? 'area-personale.php#recensioni' : 'admin.php#recensioni',
        ];
        $elimina = fn () => recensione_elimina($id);
        $ritorno = $pagina['annulla'];
        $fatto = 'Recensione eliminata.';
        break;

    case 'account':
        if (e_unico_admin($utente)) {
            imposta_messaggio('errore', 'Sei l\'unico amministratore: senza il tuo account nessuno potrebbe gestire il sito, quindi non si può eliminare.');
            reindirizza('profilo-modifica.php');
        }
        $pagina = [
            'titolo'      => 'Eliminare il tuo account?',
            'descrizione' => 'Account "' . $utente['username'] . '" di ' . $utente['nome'] . '.',
            'conseguenze' => 'Verranno cancellati profilo, annunci, animali, richieste e le recensioni legate ai tuoi soggiorni.',
            'pulsante'    => 'Sì, elimina il mio account',
            'annulla'     => 'profilo-modifica.php',
        ];
        $elimina = function () use ($id_utente): void {
            utente_elimina($id_utente);
            esci_utente();
            session_start();
        };
        $ritorno = 'index.php';
        $fatto = 'Il tuo account è stato eliminato. Grazie per aver fatto parte di Home Pals.';
        break;

    case 'utente':
        $altro = $id === null ? null : utente_per_id($id);
        if ($altro === null) {
            errore_http(404);
        }
        if (!$admin || $id === $id_utente) {
            errore_http(403);
        }
        $pagina = [
            'titolo'      => 'Eliminare l\'account di ' . $altro['nome'] . '?',
            'descrizione' => 'Account "' . $altro['username'] . '", ' . $altro['citta'] . '.',
            'conseguenze' => 'Verranno cancellati profilo, annunci, animali, richieste e le recensioni legate ai suoi soggiorni.',
            'pulsante'    => 'Sì, elimina l\'account',
            'annulla'     => 'admin.php#utenti',
        ];
        $elimina = fn () => utente_elimina($id);
        $ritorno = 'admin.php#utenti';
        $fatto = 'Account eliminato.';
        break;

    default:
        errore_http(404);
}

$errori = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifica_csrf();
    // Per eliminare il proprio account si chiede di nuovo la password.
    if ($tipo === 'account') {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($password === '') {
            $errori['password'] = 'Compila il campo Password.';
        } elseif (!password_verify($password, $utente['password_hash'])) {
            $errori['password'] = 'Password: non è corretta.';
        }
    }
    if ($errori === []) {
        $elimina();
        imposta_messaggio('successo', $fatto);
        reindirizza($ritorno);
    }
}

mostra_pagina([
    'titolo'      => titolo_form('Conferma eliminazione', $errori),
    'descrizione' => 'Conferma l\'eliminazione dei dati selezionati.',
    'keywords'    => 'elimina',
    'indicizza'   => false,
    'attiva'      => $admin ? 'admin' : 'area',
    'briciole'    => [['Area personale', 'area-personale.php'], ['Conferma eliminazione', null]],
    'contenuto'   => compila('pages/elimina.html', $pagina + [
        'tipo'     => $tipo,
        'query_id' => $id === null ? '' : '&id=' . $id,
        'csrf'     => token_csrf(),
    ], [
        'riepilogo'         => riepilogo_errori($errori),
        'conferma_password' => $tipo === 'account' ? componente('conferma-password', stato_campi(['password'], $errori)) : '',
    ]),
]);
