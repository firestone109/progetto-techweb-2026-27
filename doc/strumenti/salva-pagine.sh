#!/usr/bin/env bash
# Salva in $1 l'HTML di ogni pagina del sito, nei vari stati (visitatore, user, admin, form con errori).
O="$1"; B="${2:-http://localhost:8080}"; J="$O/.cookie"
mkdir -p "$O"
tok() { curl -s -c "$J" -b "$J" "$B/$1" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
esci() { rm -f "${J:?}"; }
login() { esci; local t; t=$(tok accedi.php); curl -s -c "$J" -b "$J" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "username=$1" --data-urlencode "password=$2" "$B/accedi.php"; }
salva() { local n; n=$(echo "$1_$2" | tr '/?=&.' '_____'); curl -s -c "$J" -b "$J" "$B/$2" > "$O/$n.html"; }
post() { local n="$1" url="$2"; shift 2; local t; t=$(tok "$url"); curl -s -c "$J" -b "$J" --data-urlencode "csrf=$t" "$@" "$B/$url" > "$O/$n.html"; }

esci
for p in index.php annunci.php "annunci.php?citta=Bologna" "annunci.php?specie=2" "annunci.php?citta=Bologna&specie=2&tipo=1" "annunci.php?citta=zzz" "annunci.php?dal=2099-13-01&al=2000-01-01" \
    annuncio.php?id=1 annuncio.php?id=5 annuncio.php?id=10 animale.php?id=1 animale.php?id=9 profilo.php?id=2 profilo.php?id=1 \
    come-funziona.php accessibilita.php crediti.php accedi.php registrati.php 404.php annuncio.php?id=999 area-personale.php; do salva anon "$p"; done
post anon_registrati_errori registrati.php --data-urlencode "nome=   " --data-urlencode "email=x" --data-urlencode "username=user" \
    --data-urlencode "password=abc" --data-urlencode "conferma=abd" --data-urlencode "citta=P4dova"
post anon_accedi_errori accedi.php --data-urlencode "username=user" --data-urlencode "password=sbagliata"

login user user
for p in area-personale.php annuncio-modifica.php annuncio-modifica.php?id=1 annuncio-modifica.php?id=10 animale-modifica.php \
    animale-modifica.php?id=1 profilo-modifica.php recensione-modifica.php?prenotazione=9 recensione-modifica.php?prenotazione=8 \
    "elimina.php?tipo=annuncio&id=1" "elimina.php?tipo=animale&id=1" elimina.php?tipo=account annuncio.php?id=3 annuncio.php?id=1 \
    admin.php profilo.php?id=2; do salva user "$p"; done
post user_annuncio_errori annuncio-modifica.php --data-urlencode "titolo=  " --data-urlencode "citta=1" --data-urlencode "tipo=99" \
    --data-urlencode "descrizione=corta" --data-urlencode "data_inizio=2000-01-01" --data-urlencode "data_fine=xx" --data-urlencode "foto_alt=ab"
post user_annuncio_bloccato_errori annuncio-modifica.php?id=10 --data-urlencode "titolo=" --data-urlencode "foto_rimuovi[]=10"
post user_animale_errori animale-modifica.php?id=1 --data-urlencode "nome=" --data-urlencode "eta=99" --data-urlencode "rimuovi_foto=si" --data-urlencode "foto_alt="
post user_profilo_errori profilo-modifica.php --data-urlencode "azione=profilo" --data-urlencode "nome=" --data-urlencode "email=marco@homepals.example" --data-urlencode "rimuovi_foto=si"
post user_password_errori profilo-modifica.php --data-urlencode "azione=password" --data-urlencode "attuale=no" --data-urlencode "nuova=corta" --data-urlencode "conferma=x"
post user_recensione_errori recensione-modifica.php?prenotazione=9 --data-urlencode "testo=breve"
post user_prenota_errori annuncio.php?id=2 --data-urlencode "messaggio=  "
post user_elimina_account_errori elimina.php?tipo=account --data-urlencode "password=sbagliata"
# pagina con messaggio di conferma (flash) dopo un redirect
t=$(tok annuncio.php?id=4); curl -s -L -c "$J" -b "$J" --data-urlencode "csrf=$t" --data-urlencode "messaggio=Messaggio di prova per la validazione." "$B/annuncio.php?id=4" > "$O/user_messaggio_flash.html"

login admin admin
for p in admin.php "elimina.php?tipo=utente&id=3" "elimina.php?tipo=recensione&id=1" profilo.php?id=3 annuncio.php?id=10; do salva admin "$p"; done
esci
ls "$O"/*.html | wc -l
