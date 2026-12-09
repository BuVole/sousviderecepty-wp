# Změny v databázi pro nasazení na ostrý web

Šablona (kód) je v tomto repozitáři. Tyto změny jsou ale **v databázi** testovacího webu
(novy.sousviderecepty.cz) a na ostrém webu je při nasazení musíme udělat znovu.
Databázi testovacího webu na ostrý web **nekopírujeme**.

## Yoast SEO
- [ ] Archiv receptů – titulek: `Sous vide recepty – teploty a časy vaření %%page%% %%sep%% %%sitename%%`
- [ ] Archiv receptů – popis: „Všechny sous vide recepty na jednom místě: hovězí, vepřové, drůbež, ryby, zelenina i dezerty. U každého receptu přesná teplota lázně a čas vaření.“
- [ ] Kategorie – šablona meta popisu: `%%category_description%%`
- [ ] Po změně titulků obnovit indexables (Yoast → Nástroje → Optimalizace dat), nebo upravit tabulku `yoast_indexable` (záznam post-type-archive / osetin_recipe)

## Kategorie
- [ ] Kategorie „Sous vide“ (ID 102) – popis: „Články a návody o vaření metodou sous vide: jak to funguje, jaké vybavení zvolit, bezpečnost, vakuování a tipy, jak dosáhnout dokonalého výsledku.“

## Stránky
- [ ] Vytvořit stránku **O nás** se slugem `o-nas` (text doplnit – sekce „Jak recepty vznikají“)
- [ ] Ukázkové stránky po šabloně Neptune přepnout do konceptu (ID): 2755 3337 12 11 10 9 8 7 6 5 2 744 730 920 919 692 688 632 631 630 629 607 600 598 596 585 579 568 564 563 562 561 560 559 558 557 548 494 490 476 472 470 465 415 918 320 723 333 331
  (staré adresy /recepty/, /contact-us/, /about-us/… přesměrovává šablona 301)

## Autoři (Uživatelé → profil)
- [ ] Skutečné jméno pro „ladyambientte“ a „Damiján“ + „Zobrazovat jméno“
- [ ] Fotka, specializace, krátké představení, bio, sociální sítě (pole Yoast)
  Na testovacím webu jsou vyplněné u uživatelů 1, 3, 27, 28, 29, 30, 32, 33, 35 (avatary s iniciálami) – přenést skriptem (meta sv_avatar, sv_job, sv_short, description) a avatary nahrát do médií

## Nastavení šablony
- [ ] Bannery: nahrát skutečné bannery (Bannery → Přidat). Testovací bannery na testovacím webu: 6023, 6025, 6028
- [ ] Slevový kód: Bannery → Slevový kód (kód, odkaz do obchodu, platnost)

## Obsah k doplnění
- [ ] 32 receptů bez počtu porcí (seznam: docs/recepty-bez-porci.md)
- [x] 4 chybné odkazy v obsahu (recept 6001, příspěvky 3234, 5952, 5942) – opraveno na ostrém webu 9. 12. 2026

## Skripty (docs/nasazeni/)
- `sh docs/nasazeni/zaloha.sh` – záloha ostré DB a wp-content do `private/` na serveru
- `sh docs/nasazeni/nasadit.sh` – zkouška nanečisto (nic nemění), `… nasadit.sh ostre` – skutečné nasazení
  (nahraje šablonu, Yoast, kategorie 102, O nás, ukázkové stránky do konceptu, profily autorů, aktivace, cache)
- `sh docs/nasazeni/vratit.sh` – okamžitý návrat ke šabloně Neptune
- Zkouška nanečisto 9. 12. 2026 proběhla bez chyby; záloha zaloha-db-20261209-1711.sql.gz
- **Nasazeno na ostrý web 9. 12. 2026 v 17:20** (záloha před nasazením: zaloha-db-20261209-1719.sql.gz)

## Úpravy šablony po nasazení
Po nahrání změn šablony na ostrý web vždy smazat i cache WP Fastest Cache včetně sloučených stylů
(`wp fastest-cache clear all` je nemaže):
`rm -rf wp-content/cache/wpfc-minified/* wp-content/cache/all/* wp-content/cache/wpfc-mobile-cache/*`
- 9. 12. 2026: plugin Brave Popup Builder odinstalován (ostrý i testovací web) – nepoužívaný, nahrazen záložkou Slevový kód
