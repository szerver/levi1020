# Szirony webáruház – útmutató (programozás nélkül)

A „Szirony” csak munkanév (régi magyar bőrfűző szál). Bármikor átírható: **Beállítások → Általános → A honlap címe**. A képeken lévő felirat a 3D modellekben van; névváltásnál ezeket újra kell készíteni.

## Mi mire való?

| Mappa | Tartalom |
|---|---|
| `telepitheto/` | A két fájl, amit a WordPressbe fel kell töltened |
| `marketing/kesz/` | Kész hirdetések szöveggel: Instagram, Facebook, story, link |
| `marketing/tiszta-kepek/` | Ugyanezek szöveg nélkül, saját felirathoz |
| `marketing/videok/` | Körbeforgó táskák, négyzetes és álló formában |
| `marketing/3d-modellek/` | Forgatható 3D modellek (.glb) |
| a többi mappa | A forráskód; csak fejlesztőnek kell |

## Telepítés (kb. fél óra)

1. **Tárhely és domain.** Bármelyik WordPress-barát magyar tárhely jó (PHP 8.1 vagy újabb). Kérd a WordPress telepítését és az SSL-tanúsítványt (https).
2. A WordPressben: **Bővítmények → Új hozzáadása** → keresd meg: **WooCommerce** → Telepítés → Bekapcsolás. A varázslót kihagyhatod.
3. **Bővítmények → Új hozzáadása → Bővítmény feltöltése** → `telepitheto/szirony-bolt.zip` → Bekapcsolás.
4. **Megjelenés → Sablonok → Új hozzáadása → Sablon feltöltése** → `telepitheto/szirony.zip` → Bekapcsolás.
5. Bal oldalt: **Szirony Bolt** → **Webáruház beállítása** gomb. Ez létrehoz mindent: oldalakat, szállítást, fizetést, mintatermékeket.
6. Ugyanitt töltsd ki a **cégadatokat**. Maguktól bekerülnek az ÁSZF-be, az impresszumba és az adatkezelési tájékoztatóba.

## Új termék felvétele

**Termékek → Új hozzáadása**: név, leírás, ár, kép, kategória, majd **Közzététel**. Ennyi, a termék rögtön látszik a boltban.
Több szín esetén a legegyszerűbb: a terméklistában egy meglévő terméknél **Duplikálás**, majd átírod.
A **Termékadatok → Általános** fülön van még: 3D modell címe, monogram kérhető-e, gyártó adatai.
Új kategória: **Termékek → Kategóriák**, a menübe pedig a **Megjelenés → Menük** alatt teheted be.
Kezdőlapi kép, szöveg és színek: **Megjelenés → Testreszabás → Szirony**.

## Bankkártyás fizetés bekötése

Az átutalás és az utánvét azonnal működik. A „Bankkártya (demó)” csak bemutató. Valódi kártyás fizetéshez szerződés kell egy szolgáltatóval; utána a bővítményét telepíted, és beírod a tőle kapott kulcsot:

- **Barion**: „Barion Payment Gateway for WooCommerce”
- **SimplePay (OTP)**: „WPXpert Payment Gateway for SimplePay”, vagy a SimplePay által ajánlott bővítmény
- **Stripe**: „WooCommerce Stripe Payment Gateway”

Ezeket a bővítményeket mások készítik, valódi szerződés nélkül nem tudtuk kipróbálni őket. Élesítés előtt végezz próbavásárlást a szolgáltató tesztmódjában. Utána a **Szirony Bolt** oldalon vedd ki a pipát a **Demó mód** mellől.

## Élesítés előtt kötelező

A **Szirony Bolt** oldalon lévő lista mutatja, mi hiányzik. A legfontosabbak:

- [ ] **Ügyvéd nézze át** az ÁSZF-et és az adatkezelési tájékoztatót. Ezek gondosan megírt minták, de nem jogi tanács.
- [ ] Az adatkezelési tájékoztatóba írd be név szerint a futárt, a tárhelyet, a számlázót és a fizetési szolgáltatót.
- [ ] **Uniós szavatossági tájékoztató** (2026. szeptember 27-től): a hivatalos, nem módosítható képet töltsd fel a Médiatárba, és a címét írd be a beállításoknál.
- [ ] **Számlázó**: Billingo vagy Számlázz.hu bővítmény (NAV-adatszolgáltatás).
- [ ] **Kétlépcsős belépés**: „Two-Factor” bővítmény a saját fiókodhoz.
- [ ] **Biztonsági mentés**: kérj napi mentést a tárhelytől.
- [ ] Ha **alanyi áfamentes** vagy: WooCommerce → Beállítások → Általános → kapcsold ki az adót, és a láblécben is írasd át az „áfát tartalmazzák” mondatot.
- [ ] A mintatermékek szövegét, árát, anyagát és fotóit cseréld a sajátjaidra. A 3D képek nem valódi termékről készültek, ezért valós áru hirdetéséhez a tényleges terméket mutató képet használj.
- [ ] A „Szirony” név és a domain foglaltságát ellenőrizd a védjegyadatbázisban (SZTNH, EUIPO).

## Mi van beépítve?

**Vásárlás**: vendégként és regisztrálva is; irányítószám-, telefonszám- és adószám-ellenőrzés; céges számla; csomagautomata, futár, személyes átvétel; 40 000 Ft felett ingyenes kiszállítás; utánvétdíj; monogram felárral.

**GDPR és fogyasztóvédelem**: sütisáv egyenrangú elutasítással; Google Analytics és Meta Pixel csak engedély után; saját szerverről töltött betűk; adatmásolat és törlés kérése a fiókból; külön, előre be nem jelölt hírlevél-pipa; automatikus adattörlési határidők; „Megrendelés fizetési kötelezettséggel” gomb; kétlépcsős online elállás azonnali visszaigazoló e-maillel; akciónál a megelőző 30 nap legalacsonyabb ára; gyártói adatok.

**Kibervédelem**: 5 hibás belépés után zárolás; erős jelszó megkövetelése; robotcsapda; rendelési kísérletek korlátozása (kártyatesztelők ellen); biztonsági fejlécek; XML-RPC tiltása; felhasználónevek elrejtése; kódszerkesztő tiltása; automatikus frissítés; 30 napos biztonsági napló.

A hírlevélre feliratkozók időbélyege a rendelésnél tárolódik; magát a kiküldést egy hírlevélprogrammal kell megoldani.

## Fejlesztőnek

- Helyi próba: `.env.minta` → `.env`, majd `docker compose up`
- Tesztek futó bolton: `tesztek/vasarlas.mjs`, `tesztek/biztonsag.sh`; a kattintható demóé: `tesztek/demo.mjs`
- ZIP-ek és demó újraépítése: `./csomagol.sh`; 3D képek: `marketing/3d-forras/render.py` (`pip install bpy`)
- Fordított proxy vagy CDN mögött állítsd be a valódi `REMOTE_ADDR`-t a szerveren, különben a belépésvédelem minden látogatót egy IP-címnek lát.
- Harmadik féltől származó fájlok: `model-viewer` (Apache-2.0), Bodoni Moda és Instrument Sans (SIL OFL 1.1).
