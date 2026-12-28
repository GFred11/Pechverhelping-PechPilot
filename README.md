# PechPilot – Pechverhelping

Groepsproject XD: een webapplicatie voor een pechverhelpingsdienst, gebouwd in **PHP (OOP) + MySQL**.
Een medewerker (admin) voert klanten in en activeert ze. Klanten melden pech, de medewerker stuurt een dépanneur uit, en de dépanneur sluit het dossier af. Het bedrijf volgt klanten, pechverhelpers en winst op.

## Links

| | |
|---|---|
| 🌐 **Live URL** | https://pechpilot-web-production.up.railway.app/ |
| 💻 **Repository** | https://github.com/GFred11/Pechverhelping-PechPilot |
| 📋 **Projectbord** | https://github.com/users/GFred11/projects/4 |
| 🎨 **Design (Figma)** | https://www.figma.com/design/xvAltRVd2w9HApRYl0R5R1/Pechverhelping-design |
| 🎬 **Demovideo** | _unlisted link, max. 5 min_ |

## Testaccounts

| Rol | E-mail | Wachtwoord |
|---|---|---|
| Admin / medewerker | admin@admin.com | Admin |
| Klant (0 oproepen) | user@user.com | User |
| Dépanneur | depanneur1@pechpilot.test | Depanneur1 |
| Dépanneur | depanneur2@pechpilot.test | Depanneur2 |
| Klant (1 oproep) | klant1@pechpilot.test | Klant1 |
| Klant (3 oproepen) | klant3@pechpilot.test | Klant3 |
| Klant (4 oproepen) | klant4@pechpilot.test | Klant4 |
| Klant (niet geactiveerd) | inactief@pechpilot.test | Inactief |
| Werknemer (Godfred) | gfred11@gmail.com | 123456 |
| Werknemer (Jasper) | jaspxr07@gmail.com | 123456 |
| Werknemer (Victor) | victorcoremans@gmail.com | 123456 |
| Werknemer (Angelo) | angelocrvll@gmail.com | 123456 |

## Bedrijfsregels

| Regel | Waarde |
|---|---|
| Jaarabonnement | €200 excl. btw (21% btw → €242 incl.) |
| Klant worden | enkel als een medewerker de klant invoert en activeert |
| Inbegrepen oproepen per jaar | 3 |
| Extra oproep (4e en volgende) | €80 voor de klant |
| Kost per afgehandelde oproep voor het bedrijf | €100 (uitbetaling aan de dépanneur) |

## Techniek & regels

- **OOP**: alle logica en queries zitten in klassen in `classes/` (private properties, getters/setters, PDO). Pagina's roepen enkel methodes op.
- **Veiligheid**: prepared statements (geen SQL-injectie), `htmlspecialchars()` op alle output (geen XSS).
- **AJAX**: elk teamlid bouwt minstens 1 AJAX-feature (endpoints in `ajax/`, die JSON teruggeven).
- **Git & AI-workflow**: elk werk start met een issue (template *Nieuwe taak*), branch `naam/issueN`, commits met `Refs #N`, laatste commit `Fixes #N` + reflectie, merge via pull request. Regels voor de AI-assistent staan in `AGENTS.md`. Uitleg: `docs/WERKWIJZE.md`.

## Mappenstructuur

```
├── bootstrap.php          Sessie + config + autoload van klassen (bovenaan elke pagina)
├── index.php              Startpagina
├── classes/               OOP: Db, User, Customer, Vehicle, Subscription, Invoice, AssistanceCall, Employee, Report, Overview
├── ajax/                  AJAX-endpoints (geven JSON terug)
├── klant/                 Schermen voor de klant
├── pechverhelper/         Schermen voor de dépanneur
├── admin/                 Schermen voor de medewerker
├── includes/              Herbruikbare stukken HTML (head, nav, sidebar) + config
├── assets/css|js|img/     variables.css (design tokens), base.css, components.css, main.js
├── database/              schema.sql + seed.sql
└── docs/                  WERKWIJZE.md · TAAKVERDELING.md · ANALYSE.md
```

## Lokaal opstarten

1. Installeer **XAMPP**, **Laragon** of **MAMP**.
2. Clone deze repo in de `htdocs`- of `www`-map (zie `docs/WERKWIJZE.md`).
3. Kopieer `includes/config.example.php` naar `includes/config.php` en vul je databasegegevens in.
4. Importeer `database/schema.sql` en daarna `database/seed.sql` via phpMyAdmin. Het schema verwijdert geen bestaande tabellen; importeer de testdata uit `seed.sql` slechts één keer in een lege database.
5. Surf naar `http://localhost/Pechverhelping-PechPilot/`.

## Online (Railway)

- Elke merge naar `main` zet de site automatisch online (GitHub Action `.github/workflows/railway.yml`, met de `Dockerfile`).
- De databaseverbinding online komt uit de omgevingsvariabelen van Railway (`MYSQLHOST`, `MYSQLUSER`, …); `includes/config.php` is daar niet nodig.
- `.dockerignore` houdt `database/`, `docs/*.md`, `scripts/` en `.git` van de server: die bestanden zijn online niet te downloaden.

## Team

| Voornaam| GitHub | Pakket |
|---|---|---|
| Godfred | [@GFred11](https://github.com/GFred11) | A – Accounts & klantbeheer + projectleider |
| Jasper | [@Jaspxr07](https://github.com/Jaspxr07) | B – Klant: pech melden |
| Victor | [@VictorCoremans](https://github.com/VictorCoremans) | C – Dépanneur + online zetten |
| Angelo | [@AngeloCrvll](https://github.com/AngeloCrvll) | D – Database, OOP & dispatch |
