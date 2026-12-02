<!-- Titel van je PR = conventional commit, bv. "feat(klant): pech melden formulier" -->

## Wat heb ik gedaan?

Closes #<!-- nummer van het issue → staat na de merge automatisch op Done -->

## Hoe test je dit?
1.
2.

## Checklist
- [ ] Geen SQL in pagina's: alle queries zitten in een klasse in `classes/`
- [ ] Prepared statements met `:placeholders` (geen SQL-injectie)
- [ ] Alle output van gebruikers via `htmlspecialchars()` (geen XSS)
- [ ] Ziet eruit zoals in Figma (kleuren via `var(--…)`)
- [ ] Getest: geen PHP-warnings of -fouten
- [ ] Geen `config.php` of wachtwoorden meegestuurd
