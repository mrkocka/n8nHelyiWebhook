# n8n helyi webhook WordPresshez

[English documentation](README.md)

A bővítménnyel WordPress-űrlapok beküldéseit, például egy Elementor Pro kapcsolati űrlap adatait, saját üzemeltetésű n8n-munkafolyamatba továbbíthatod. Helyi fejlesztéshez engedélyezhetsz egy privát IPv4-címen elérhető webhookot, és külön bekapcsolhatod a HTTP-fejléc alapú hitelesítést.

## Hogyan működik?

| Funkció | Működés |
| --- | --- |
| Helyi webhook engedélyezése | A WordPress HTTP API URL-ellenőrzése egyetlen, pontosan megadott, RFC 1918 szerinti privát IPv4-címre mutató webhook URL-re kap kivételt. Az egyezés a megadott portot is figyelembe veszi. |
| Fejléc alapú hitelesítés | A bővítmény az `X-Webhook-Key` fejlécet a megadott teljes webhook URL-re küldött kérésekhez adja hozzá, és ezeknél a kéréseknél letiltja az átirányítások követését. |
| WordPress-beállítások | A bővítmény a WordPress Settings API-ját használja. A beállításokhoz `manage_options` jogosultság kell. A két funkció külön kapcsolható. |

Mindkét funkció támogatja az n8n `/webhook-test/` és `/webhook/` útvonalait. Az integráció a WordPress HTTP API-t használó küldőkkel működik, például az Elementor Pro Webhook műveletével.

## Telepítés

[A bővítmény letöltése ZIP-fájlként a mrkocka.hu weboldalról](https://mrkocka.hu/download.php?slug=project-download-n8n-helyi-webhook)

WordPress 5.9 vagy újabb és PHP 7.4 vagy újabb szükséges.

1. Másold a repó fájljait a `wp-content/plugins/n8n-helyi-webhook/` mappába. Az `n8n-helyi-webhook.php` fájl közvetlenül ebbe a mappába kerüljön.
2. A **Bővítmények** menüben kapcsold be az **n8n helyi webhook** bővítményt.
3. Nyisd meg a **Beállítások → n8n helyi webhook** oldalt.

## Kipróbálás n8n-nel és Elementorral

1. Hozz létre egy n8n-munkafolyamatot egy POST kéréseket fogadó **Webhook** csomóponttal. Másold ki a teszt URL-t, majd kattints a **Listen for test event** gombra.
2. Privát IPv4-cím használatakor kapcsold be a **Helyi tesztelés** funkciót WordPressben, és add meg a teljes teszt URL-t, például `http://192.168.1.50:5678/webhook-test/contact-form`. Az n8n-címnek elérhetőnek kell lennie a WordPress-kiszolgálóról.
3. Ha hitelesítést is szeretnél, válaszd a **Header Auth** beállítást az n8n Webhook csomópontjában. A fejléc neve legyen `X-Webhook-Key`. A WordPressben is kapcsold be a **Header Auth** funkciót, add meg a teljes webhook URL-t, és mindkét oldalon ugyanazt a véletlenszerűen generált kulcsot használd. A kulcs 32–512 nyomtatható ASCII-karakterből állhat, szóköz nélkül.
4. Az Elementor Pro űrlap **Webhook** műveletében add meg ugyanezt az URL-t. Küldd be az űrlapot, majd nézd meg a beérkezett adatokat az n8n-ben.
5. Folyamatos használathoz tedd közzé az n8n-munkafolyamatot, majd cseréld a teszt URL-t az éles URL-re az Elementorban és a bővítmény érintett beállításaiban. Ha a hitelesített URL megváltozik, add meg újra a kulcsot.

A kulcsot a WordPress a beállítások adatbázisában tárolja, így az adatbázis-mentésekbe is bekerül. Nyilvános végpontnál használj HTTPS-t. Belső HTTP-kapcsolaton a kulcs titkosítás nélkül halad a hálózaton.

## Forráskód és licenc

A bővítmény [GPL-2.0-or-later](LICENSE) licenc alatt érhető el. Az angol nyelvű [readme.txt](readme.txt) tartalmazza a változásnaplót és az adatkezelés részleteit.
