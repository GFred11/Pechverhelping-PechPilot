<!-- Titel = zelfde stijl als je commit, bv. "feat: formulier pech melden" -->

## Wat
<!-- Wat heb je gebouwd of aangepast? -->

## Getest
<!-- Hoe heb je getest? bv. "login.php geopend, ingelogd als admin@admin.com, doorgestuurd naar admin/" -->

Fixes #<!-- issuenummer: het issue sluit automatisch na de merge -->

## Checklist
- [ ] De laatste commit bevat `Fixes #nummer` + mijn reflectie (Geleerd / AI hielp / Bijgestuurd / Volgende keer)
- [ ] Geen SQL in pagina's: alle queries zitten in een klasse in `classes/`
- [ ] Prepared statements met `:placeholders` (geen SQL-injectie)
- [ ] Alle output van gebruikers via `htmlspecialchars()` (geen XSS)
- [ ] Getest in de browser: geen PHP-warnings of -fouten
- [ ] Geen `config.php` of wachtwoorden meegestuurd
