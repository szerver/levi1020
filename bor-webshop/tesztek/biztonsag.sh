#!/bin/bash
# Védelmi próbák futó bolton. Használat: ALAP=http://127.0.0.1:8080 ./biztonsag.sh   (15 percre kizárja a saját IP-címedet a belépésből)
A=${ALAP:-http://127.0.0.1:8080}; H=0; ok(){ if [ "$1" = 1 ]; then echo "  OK  $2"; else echo "HIBA  $2"; H=1; fi; }
k(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }
F=$(curl -sI "$A/" | tr 'A-Z' 'a-z'); for f in "x-content-type-options: nosniff" x-frame-options referrer-policy permissions-policy "frame-ancestors"; do ok $(grep -c "$f" <<<"$F") "fejléc: $f"; done
ok $([ "$(k "$A/wp-json/wp/v2/users")" = 404 ] && echo 1) "felhasználólista a REST API-n rejtve"
L=$(curl -s -o /dev/null -w '%{redirect_url}' "$A/?author=1"); ok $([[ "$L" != *author/* ]] && echo 1) "szerzőfelderítés blokkolva"
ok $(curl -s -d '<methodCall><methodName>wp.getUsersBlogs</methodName><params><param><value>a</value></param><param><value>b</value></param></params></methodCall>' "$A/xmlrpc.php" | grep -cE 'faultCode|XML-RPC') "XML-RPC kikapcsolva"
ok $([ "$(curl -s "$A/" | grep -ciE '<meta name="generator" content="wordpress')" = 0 ] && echo 1) "WordPress-verzió rejtve"
ok $([ "$(k "$A/?sz-demo-bank=1&kulcs=rossz")" = 403 ] && echo 1) "idegen rendelés fizetése kulcs nélkül tiltva"
X=$(curl -s "$A/elallas/?rendeles=%22%3E%3Cscript%3Ealert(1)%3C/script%3E"); ok $([ "$(grep -c '<script>alert(1)' <<<"$X")" = 0 ] && echo 1) "XSS az elállási űrlapon semlegesítve"
ok $(curl -s -d 'el_lepes=megerosit&el_nev=a&el_email=a@example.com&el_rendeles=1' "$A/elallas/" | grep -c 'Az oldal lejárt') "elállás CSRF-védelem"
J=$(mktemp); curl -s -c $J "$A/wp-login.php" -o /dev/null
for i in 1 2 3 4 5; do E=$(curl -s -b $J -d "log=mester&pwd=rossz$i&testcookie=1" "$A/wp-login.php"); done
ok $(grep -c 'Hibás belépési adatok' <<<"$E") "hibaüzenet nem árulja el, létezik-e a fiók"
ok $(curl -s -b $J -d "log=mester&pwd=${JELSZO:-x}&testcookie=1" "$A/wp-login.php" | grep -c 'Túl sok sikertelen') "5 hiba után zárolás (helyes jelszóval is)"
rm -f $J; exit $H
