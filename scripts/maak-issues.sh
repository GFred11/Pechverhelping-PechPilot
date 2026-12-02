#!/usr/bin/env bash
# =====================================================================
#  Maakt labels, sprints (milestones) en alle issues aan in jullie repo.
#
#  1. Vul hieronder de GitHub-gebruikersnamen in (na jullie bespreking).
#     Werkt ook met de oude bash 3.2 van macOS.
#     Laat je ze leeg, dan worden de issues aangemaakt zonder assignee
#     en kunnen jullie dat later op GitHub doen.
#  2. In Git Bash / Terminal, IN de map van de repo:
#        gh auth login
#        bash scripts/maak-issues.sh
#
#  Voer dit maar 1 keer uit, anders krijg je dubbele issues.
# =====================================================================
set -u

# GitHub-GEBRUIKERSNAMEN (niet de echte namen!) – zie repo → Settings → Collaborators
WIE_A="GFred11"   # Godfred – Pakket A: Accounts & klantbeheer
WIE_B="Jaspxr07"       # Jasper  – Pakket B: Klant, pech melden
WIE_C="VictorCoremans"   # Victor  – Pakket C: Dépanneur + online
WIE_D="AngeloCrvll"     # Angelo  – Pakket D: Database, OOP & dispatch
WIE_LEIDER="GFred11"  # Godfred – projectleider

FIGMA="https://www.figma.com/design/xvAltRVd2w9HApRYl0R5R1/Pechverhelping-design"

command -v gh >/dev/null || { echo "GitHub CLI (gh) niet gevonden. Installeer via https://cli.github.com"; exit 1; }
gh repo view >/dev/null 2>&1 || { echo "Geen GitHub-repo gevonden. Ga eerst met 'cd' naar de map van jullie repo."; exit 1; }
if [ -n "$(gh issue list --state all --limit 1 --json number --jq '.[].number')" ]; then
  read -r -p "Er bestaan al issues in deze repo. Toch doorgaan? (j/n) " ok
  [ "$ok" = "j" ] || exit 0
fi

echo "▶ Labels…"
label() { gh label create "$1" --color "$2" --description "$3" --force >/dev/null && echo "  ✔ $1"; }
label "setup"         "BDBDB7" "Project, tools, hosting, afspraken"
label "frontend"      "FFCC00" "HTML + CSS"
label "backend"       "111111" "PHP-pagina's en formulieren"
label "oop"           "6E40C9" "Klassen in classes/ (getters, setters, PDO)"
label "database"      "2459D6" "MySQL: tabellen, testdata"
label "ajax"          "F7DF1E" "AJAX-feature (fetch + JSON)"
label "security"      "D3302A" "XSS, SQL-injectie, rollen"
label "docs"          "6B6B66" "README, analyse, video, eindfactuur"
label "klant"         "FFF6CC" "Rol klant"
label "dépanneur"     "E1F4E8" "Rol pechverhelper"
label "admin"         "E3EBFC" "Rol medewerker/admin"
label "pakket A"      "FBCA04" "Accounts & klantbeheer"
label "pakket B"      "0E8A16" "Klant: pech melden"
label "pakket C"      "1D76DB" "Dépanneur + online"
label "pakket D"      "5319E7" "Database, OOP & dispatch"
label "grootte: S"    "F2F2EE" "Een paar uur"
label "grootte: M"    "E6E6E1" "± een dag"

echo "▶ Sprints (1 week per sprint)…"
ms() { gh api "repos/{owner}/{repo}/milestones" -f title="$1" -f description="$2" --silent 2>/dev/null && echo "  ✔ $1" || echo "  • $1 (bestond al)"; }
S0="Sprint 0 · Setup";                 ms "$S0" "Repo, board, database, CSS-basis, analyse. Iedereen kan lokaal werken."
S1="Sprint 1 · Inloggen & OOP-basis";  ms "$S1" "Demo: inloggen als admin en als klant, elke rol ziet zijn eigen layout."
S2="Sprint 2 · Klant wordt actief";    ms "$S2" "Demo: admin voert klant in en activeert; klant ziet zijn lidkaart."
S3="Sprint 3 · Pech melden";           ms "$S3" "Demo: klant meldt pech (ook 4e oproep = €80), admin ziet hem live binnenkomen."
S4="Sprint 4 · Dispatch & afsluiten";  ms "$S4" "Demo: admin stuurt dépanneur, die vertrekt, is ter plaatse en sluit af. Klant volgt live."
S5="Sprint 5 · Overzichten & winst";   ms "$S5" "Demo: dashboard met winst, klanten- en dépanneursoverzicht, facturen."
S6="Sprint 6 · Afwerking & oplevering"; ms "$S6" "Security, responsive, live testen, video, README, eindfactuur."

echo "▶ Issues…"
# issue "titel" "labels" "sprint" "pakket" "figma-scherm (optioneel)"  <<'EOF' body EOF
issue() {
  local body; body=$(cat)
  [ -n "${5:-}" ] && body+=$'\n\n### Design\n'"$5 → $FIGMA"
  local args=(--title "$1" --label "$2,pakket ${4/LEIDER/A}" --milestone "$3" --body "$body")
  [ "$4" = "LEIDER" ] && args=(--title "$1" --label "$2" --milestone "$3" --body "$body")
  local who=""
  case "$4" in A) who="$WIE_A";; B) who="$WIE_B";; C) who="$WIE_C";; D) who="$WIE_D";; LEIDER) who="$WIE_LEIDER";; esac
  [ -n "$who" ] && args+=(--assignee "$who")
  gh issue create "${args[@]}" >/dev/null && echo "  ✔ [$4] $1" || echo "  ✘ MISLUKT: $1"
}

# ================================================================ SPRINT 0
issue "Repo, projectbord en werkafspraken" "setup,docs,grootte: S" "$S0" "LEIDER" <<'EOF'
### Omschrijving
Publieke repo + publiek GitHub Project (Kanban) opzetten en werkafspraken vastleggen.

### Acceptatiecriteria
- [ ] Repo is **public**, alle teamleden zijn collaborator
- [ ] GitHub Project (Board) is **public**, kolommen Todo · In progress · Review · Done
- [ ] Workflows aan: *Auto-add to project* (issues + PR's) en *Item closed → Done*
- [ ] Branch protection op `main` (enkel via pull request)
- [ ] Links ingevuld in het feedback-dashboard (repo + board)
- [ ] Iedereen heeft `docs/WERKWIJZE.md` gelezen
EOF

issue "Analyse: vragen aan de klant (docent) + antwoorden noteren" "docs,grootte: S" "$S0" "LEIDER" <<'EOF'
### Omschrijving
De briefing is bewust vaag. Stel de vragen uit `docs/ANALYSE.md` aan de docent en noteer de antwoorden, zodat we niets verkeerd bouwen.

### Acceptatiecriteria
- [ ] Vragen besproken met de docent
- [ ] Antwoorden genoteerd in `docs/ANALYSE.md`
- [ ] Waar nodig issues aangepast of nieuwe issues gemaakt
EOF

issue "Database: schema.sql op basis van de ERD" "database,grootte: M" "$S0" "D" <<'EOF'
### Omschrijving
Alle tabellen uit de ERD (Figma → pagina *Links*) omzetten naar `database/schema.sql`.

### Acceptatiecriteria
- [ ] Tabellen: user, customer, vehicle, subscription, subscription_vehicle, employee, assistance_call, invoice, invoice_line, payment, employee_payout
- [ ] Primary keys, foreign keys en ENUM-waarden zoals in de ERD
- [ ] `user.is_active` bestaat (klant is pas klant na activatie door een medewerker)
- [ ] Status van een oproep: `requested`, `assigned`, `en_route`, `on_site`, `completed`, `cancelled`
- [ ] Tabelnaam `user` tussen backticks in de SQL
- [ ] Draait zonder fouten op een lege database

### Technisch
Blokkeert bijna alle andere backend-issues: eerst afwerken en mergen.
EOF

issue "Database: seed.sql met testaccounts en testdata" "database,grootte: S" "$S0" "D" <<'EOF'
### Omschrijving
Testdata zodat iedereen meteen kan bouwen en de docent snel kan testen.

### Acceptatiecriteria
- [ ] **admin@admin.com / Admin** (rol admin)
- [ ] **user@user.com / User** (rol klant, actief, met voertuig en abonnement)
- [ ] 2–3 dépanneurs met login (wachtwoorden in de README)
- [ ] Klanten met 0, 1, 3 en 4 oproepen dit jaar (om de €80-regel te testen)
- [ ] 1 klant die nog **niet** geactiveerd is
- [ ] Wachtwoorden gehasht met `password_hash()`
EOF

issue "Design tokens en basis-CSS" "frontend,grootte: S" "$S0" "C" <<'EOF'
### Omschrijving
`variables.css` en `base.css` gelijkzetten met het Design System in Figma.

### Acceptatiecriteria
- [ ] Alle kleuren, tekststijlen, afstanden en hoeken als CSS-variabele
- [ ] Font Plus Jakarta Sans laadt
- [ ] Afspraak: geen losse hex-kleuren in andere CSS-bestanden
EOF

issue "CSS-component: knoppen en badges" "frontend,grootte: S" "$S0" "B" "Design System → Button, Badge" <<'EOF'
### Omschrijving
Herbruikbare klassen in `components.css`.

### Acceptatiecriteria
- [ ] `.btn` primary (geel/zwart), secondary, dark, ghost + maat L en M, met hover en focus
- [ ] `.badge` nieuw / onderweg / afgerond / geannuleerd / neutraal
- [ ] Voorbeelden op `docs/componenten.html`
EOF

issue "CSS-component: inputs, kaarten en lijsten" "frontend,grootte: S" "$S0" "B" "Design System → Input" <<'EOF'
### Acceptatiecriteria
- [ ] `.input` met label, focus en foutmelding (`.input--error`)
- [ ] `.card` (wit + rand), `.card--dark` (zwart), `.card--yellow`
- [ ] Lijstitem met icoon links en badge rechts
- [ ] Voorbeelden op `docs/componenten.html`
EOF

issue "Hosting kiezen en project online zetten" "setup,grootte: M" "$S0" "C" <<'EOF'
### Omschrijving
De docent test op de **live URL**, niet op localhost. Zet de lege startversie al online, zodat we elke sprint kunnen deployen.

### Acceptatiecriteria
- [ ] Hosting met PHP 8 + MySQL gekozen (vraag de docent of er een schoolserver is)
- [ ] Database aangemaakt, `schema.sql` en `seed.sql` geïmporteerd
- [ ] Online `includes/config.php` met de gegevens van de host (niet in Git!)
- [ ] Live URL in de README en in het feedback-dashboard
- [ ] Korte uitleg "zo deploy je" in `docs/WERKWIJZE.md`
EOF

# ================================================================ SPRINT 1
issue "OOP-basis: Db-klasse, bootstrap en mappenstructuur" "oop,backend,grootte: S" "$S1" "D" <<'EOF'
### Omschrijving
De basis staat klaar (`classes/Db.php`, `bootstrap.php`). Test ze en leg aan het team uit hoe een klasse eruitziet.

### Acceptatiecriteria
- [ ] `Db::getConnection()` werkt lokaal en online
- [ ] Autoload werkt: `new Test()` laadt `classes/Test.php`
- [ ] Voorbeeldklasse met private properties, getters/setters en een `save()`-methode in `docs/WERKWIJZE.md`
EOF

issue "User-klasse + inloggen" "oop,backend,security,grootte: M" "$S1" "A" "L1 · Inloggen (mobiel), L2 · Account niet actief, L3 · Inloggen medewerker" <<'EOF'
### Omschrijving
Inloggen met e-mail en wachtwoord voor alle rollen.

### Acceptatiecriteria
- [ ] `classes/User.php`: private properties, getters/setters, `User::findByEmail()`, `canLogin($password)` met `password_verify`
- [ ] `login.php` met foutmelding bij verkeerde gegevens
- [ ] Inactieve klant (`is_active = 0`) kan **niet** inloggen → duidelijke melding
- [ ] Na login: admin → `admin/`, klant → `klant/`, dépanneur → `pechverhelper/`
- [ ] Geen SQL in `login.php`
EOF

issue "Uitloggen en pagina's beveiligen per rol" "backend,security,grootte: S" "$S1" "A" <<'EOF'
### Acceptatiecriteria
- [ ] `logout.php` vernietigt de sessie
- [ ] Functie/methode (bv. `User::requireRole('admin')`) bovenaan elke beschermde pagina
- [ ] Een klant kan geen admin-pagina openen (getest)
EOF

issue "Layout mobiel: head en bottom nav (klant + dépanneur)" "frontend,grootte: M" "$S1" "C" "K5 · Home / P1 · Open oproepen (nav)" <<'EOF'
### Acceptatiecriteria
- [ ] `includes/head.php` (meta, CSS, `$title`)
- [ ] `includes/nav-klant.php`: Home · Pech melden · Facturen · Profiel
- [ ] `includes/nav-pechverhelper.php`: Oproepen · Actief · Uitbetalingen · Profiel
- [ ] De actieve tab is geel; layout max. 430px breed en gecentreerd
EOF

issue "Layout admin: sidebar + lege dashboardpagina" "frontend,admin,grootte: S" "$S1" "C" "A1 · Dashboard (sidebar)" <<'EOF'
### Acceptatiecriteria
- [ ] `includes/sidebar-admin.php`: Dashboard · Oproepen · Klanten · Dépanneurs
- [ ] Zwarte sidebar, actief item geel, ingelogde naam onderaan + uitloggen
- [ ] `admin/index.php` toont de layout (beveiligd voor admins)
EOF

issue "Klassen Customer en Vehicle" "oop,grootte: M" "$S1" "A" <<'EOF'
### Acceptatiecriteria
- [ ] `classes/Customer.php` en `classes/Vehicle.php` met private properties, getters/setters
- [ ] Setters valideren en gooien een `Exception` bij foute input (bv. lege nummerplaat)
- [ ] `save()`, `Customer::findByUserId()`, `Vehicle::findByCustomer()`
EOF

issue "Klassen Subscription en AssistanceCall" "oop,grootte: M" "$S1" "D" <<'EOF'
### Acceptatiecriteria
- [ ] `classes/Subscription.php`: start/einddatum, `isActive()`, `countCallsThisYear()`
- [ ] `classes/AssistanceCall.php`: properties uit de ERD, `save()`, `findById()`, `setStatus()` (enkel geldige statussen)
- [ ] `AssistanceCall::findOpen()` (status requested) voor de admin
EOF

issue "K5 · Home klant: HTML/CSS met nepdata" "frontend,klant,grootte: S" "$S1" "B" "K5 · Home" <<'EOF'
### Omschrijving
Eerst het scherm visueel bouwen, de echte data komt in sprint 2.

### Acceptatiecriteria
- [ ] Begroeting, grote gele knop "Pech? Vraag nu hulp", zwarte lidkaart, teller x/3, recente oproepen
- [ ] Gebruikt de componenten en variabelen (geen losse kleuren)
EOF

# ================================================================ SPRINT 2
issue "Admin: klant invoeren (formulier)" "admin,backend,grootte: M" "$S2" "A" "A6 · Klant toevoegen" <<'EOF'
### Omschrijving
Volgens de briefing kan iemand **enkel klant worden als een medewerker hem invoert en activeert**.

### Acceptatiecriteria
- [ ] Formulier: naam, e-mail, telefoon, adres, tijdelijk wachtwoord + 1 voertuig
- [ ] Opslaan via `User`, `Customer` en `Vehicle` (rol klant, `is_active = 0`)
- [ ] Validatie met foutmeldingen onder het veld; e-mail mag nog niet bestaan
- [ ] Alles in één transactie
EOF

issue "Admin: klant activeren met abonnement + factuur €242 (AJAX)" "admin,ajax,oop,grootte: M" "$S2" "A" "A2 · Klanten (rij Niet actief) + A7 · Klant activeren" <<'EOF'
### Omschrijving
AJAX-feature van pakket A.

### Acceptatiecriteria
- [ ] Knop/toggle "Activeren" in de klantenlijst, **zonder pagina te herladen** (`fetch` → `ajax/klant-activeren.php` → JSON)
- [ ] Bij activatie: `is_active = 1`, abonnement van 1 jaar (3 oproepen) + factuur €200 + 21% btw = €242 (berekend in PHP)
- [ ] Badge verandert naar "Actief" na het antwoord van de server
- [ ] Enkel een admin kan dit endpoint gebruiken
EOF

issue "K5 · Home klant: echte data" "klant,backend,grootte: S" "$S2" "B" "K5 · Home" <<'EOF'
### Acceptatiecriteria
- [ ] Naam, voertuig, klantnummer en "geldig tot" van de ingelogde klant
- [ ] Teller "x / 3 oproepen dit jaar" uit `Subscription::countCallsThisYear()`
- [ ] Recente oproepen met status-badge
- [ ] Alle output via `htmlspecialchars()`
EOF

issue "Klant: welkomst- en inlogscherm stylen" "frontend,klant,grootte: S" "$S2" "B" "K1 · Welkom + L1 · Inloggen" <<'EOF'
### Acceptatiecriteria
- [ ] `index.php` volgens K1, met de prijs €200/jaar excl. btw
- [ ] "Word klant" legt uit dat een medewerker je inschrijft (contactinfo), "Inloggen" → login
- [ ] Inlogscherm in dezelfde stijl
EOF

issue "Klasse Employee (dépanneur)" "oop,grootte: S" "$S2" "D" <<'EOF'
### Acceptatiecriteria
- [ ] `classes/Employee.php`: personeelsnummer, `isAvailable()`, `setAvailable()`
- [ ] `Employee::findAvailable()` voor de dispatch
EOF

issue "P1 · Dépanneur: lijst mijn oproepen (HTML/CSS + data)" "frontend,dépanneur,grootte: M" "$S2" "C" "P1 · Open oproepen" <<'EOF'
### Omschrijving
De dépanneur ziet de oproepen die een medewerker aan hem heeft toegewezen.

### Acceptatiecriteria
- [ ] Lijst van oproepen met `fk_employee_id` = ingelogde dépanneur en status `assigned`
- [ ] Per kaart: probleem, adres, hoe lang geleden, knop "Bekijk"
- [ ] Lege staat als er niets is
EOF

issue "P1 · Beschikbaar-toggle (AJAX)" "dépanneur,ajax,grootte: S" "$S2" "C" "P1 · Open oproepen" <<'EOF'
### Omschrijving
AJAX-feature van pakket C.

### Acceptatiecriteria
- [ ] Toggle past `employee.is_available` aan via `fetch` → `ajax/beschikbaarheid.php`, zonder herladen
- [ ] Bij een fout springt de toggle terug + melding
EOF

# ================================================================ SPRINT 3
issue "K6 · Pech melden: formulier" "frontend,klant,grootte: S" "$S3" "B" "K6 · Pech melden" <<'EOF'
### Acceptatiecriteria
- [ ] Voertuig kiezen (enkel eigen voertuigen)
- [ ] Probleemtype als tegels (radiobuttons gestyled), adres/locatie, beschrijving
- [ ] Melding "Dit is oproep x van 3"
EOF

issue "K6 · Pech melden: opslaan als AssistanceCall" "klant,backend,oop,grootte: M" "$S3" "B" "K6 · Pech melden" <<'EOF'
### Acceptatiecriteria
- [ ] Opslaan via `AssistanceCall` met status `requested` en `requested_at`
- [ ] `call_no_in_year` = aantal oproepen dit abonnementsjaar + 1
- [ ] Geen actief abonnement → oproep niet mogelijk + melding
- [ ] Daarna doorsturen naar de statuspagina
- [ ] Bonus: locatie via `navigator.geolocation`
EOF

issue "K7 · 4e oproep: bevestiging en €80" "klant,backend,grootte: M" "$S3" "B" "K7 · Melding 4e oproep" <<'EOF'
### Omschrijving
Max. 3 oproepen per jaar inbegrepen, daarna kost elke oproep €80 voor de klant.

### Acceptatiecriteria
- [ ] Bij oproep 4 of meer eerst een bevestiging met de kost
- [ ] Bij akkoord: `extra_fee_incl_vat = 80`; bij annuleren: niets opslaan
- [ ] Getest met de seed-klant die al 3 oproepen heeft
EOF

issue "Admin: inkomende oproepen live (AJAX)" "admin,ajax,grootte: M" "$S3" "D" "A4 · Oproepen (live)" <<'EOF'
### Omschrijving
AJAX-feature van pakket D. In de video wacht de admin op inkomende oproepen.

### Acceptatiecriteria
- [ ] `admin/oproepen.php` met de open oproepen (klant, voertuig, locatie, probleem, wachttijd)
- [ ] Elke 5–10 s `fetch` naar `ajax/open-oproepen.php` (JSON), nieuwe oproepen verschijnen **zonder herladen**
- [ ] Nieuwe oproep valt op (gele rand of badge "Nieuw"), teller in de sidebar
- [ ] Een 4e+ oproep toont "€80 extra"
EOF

# ================================================================ SPRINT 4
issue "Admin: dépanneur toewijzen aan een oproep" "admin,backend,oop,grootte: M" "$S4" "D" "A5 · Dépanneur uitsturen" <<'EOF'
### Acceptatiecriteria
- [ ] Detail van een oproep + lijst beschikbare dépanneurs (`Employee::findAvailable()`)
- [ ] "Uitsturen": `fk_employee_id` ingevuld, status → `assigned`, `accepted_at` = nu
- [ ] Een oproep kan maar 1 keer toegewezen worden
- [ ] Oproep verdwijnt uit "open" en staat bij "lopend"
EOF

issue "P2 · Oproep detail + vertrekken" "dépanneur,backend,grootte: S" "$S4" "C" "P2 · Oproep detail" <<'EOF'
### Acceptatiecriteria
- [ ] Locatie, klant (naam + tel-link), voertuig, omschrijving
- [ ] Knop "Ik vertrek" → status `en_route`
EOF

issue "P3 · Ter plaatse" "dépanneur,backend,grootte: S" "$S4" "C" "P3 · Actieve oproep" <<'EOF'
### Acceptatiecriteria
- [ ] Toont de actieve oproep van de dépanneur
- [ ] Knop "Ik ben ter plaatse" → status `on_site` → door naar dossier afsluiten
EOF

issue "P4 · Dossier afsluiten + uitbetaling €100" "dépanneur,backend,oop,grootte: M" "$S4" "C" "P4 · Dossier afsluiten" <<'EOF'
### Acceptatiecriteria
- [ ] `resolution_type`: ter plaatse hersteld / getakeld / niet opgelost
- [ ] `tow_destination` verplicht enkel bij "getakeld", plus notities
- [ ] Status → `completed`, `completed_at` = nu
- [ ] Rij in `employee_payout` met amount = 100 (klasse `EmployeePayout`)
EOF

issue "K8 · Klant volgt de status live (AJAX)" "klant,ajax,grootte: M" "$S4" "B" "K8 · Hulp onderweg" <<'EOF'
### Omschrijving
AJAX-feature van pakket B. In de video toon je hoe de klant geholpen wordt.

### Acceptatiecriteria
- [ ] Tijdlijn: aangevraagd → dépanneur toegewezen → onderweg → ter plaatse → afgerond, met tijdstippen
- [ ] Elke 5–10 s `fetch` naar `ajax/oproep-status.php?id=…` → tijdlijn en naam dépanneur updaten zonder herladen
- [ ] Een klant kan enkel de status van zijn **eigen** oproep opvragen
EOF

issue "Factuur €80 voor een extra oproep na afsluiten" "backend,oop,grootte: S" "$S4" "B" <<'EOF'
### Acceptatiecriteria
- [ ] Wordt een oproep met `extra_fee_incl_vat = 80` afgesloten → factuur + factuurlijn voor de klant
- [ ] Klasse `Invoice` met `createForExtraCall()`
EOF

# ================================================================ SPRINT 5
issue "A1 · Dashboard: KPI's en winstberekening" "admin,oop,grootte: M" "$S5" "D" "A1 · Dashboard" <<'EOF'
### Acceptatiecriteria
- [ ] Klasse `Report` (of `Stats`) met methodes voor de cijfers, geen SQL in de pagina
- [ ] Actieve klanten, afgehandelde oproepen, omzet, kosten, winst
- [ ] Omzet = actieve abonnementen × €200 + extra oproepen (€80 / 1,21)
- [ ] Kosten = som van `employee_payout.amount` · winst = omzet − kosten
- [ ] Bonus: balkjes per maand
EOF

issue "A2 · Klantenoverzicht + zoeken" "admin,frontend,backend,grootte: M" "$S5" "A" "A2 · Klanten" <<'EOF'
### Acceptatiecriteria
- [ ] Tabel: naam + e-mail, klantnr, voertuig, status (actief / niet geactiveerd / opgezegd), geldig tot, oproepen x/3
- [ ] Rood bij meer dan 3 oproepen
- [ ] Zoeken op naam of nummerplaat (prepared statement met `LIKE`)
EOF

issue "A3 · Dépanneursoverzicht + toevoegen" "admin,frontend,backend,grootte: M" "$S5" "C" "A3 · Pechverhelpers" <<'EOF'
### Acceptatiecriteria
- [ ] Tabel: naam, personeelsnr, beschikbaar ja/nee, oproepen deze maand, uitbetaling deze maand
- [ ] Formulier "+ Dépanneur toevoegen" (User met rol dépanneur + Employee)
EOF

issue "K9 · Facturen klant" "klant,frontend,backend,grootte: S" "$S5" "B" "K9 · Facturen" <<'EOF'
### Acceptatiecriteria
- [ ] Lijst met facturen (nummer, omschrijving, datum, bedrag, betaald/open)
- [ ] Totaal openstaand bovenaan
EOF

issue "P5 · Uitbetalingen dépanneur" "dépanneur,frontend,backend,grootte: S" "$S5" "C" "P5 · Uitbetalingen" <<'EOF'
### Acceptatiecriteria
- [ ] Totaal deze maand = aantal afgehandelde oproepen × €100
- [ ] Lijst met uitbetalingen en status (uitbetaald / in verwerking)
EOF

issue "K10 · Profiel en voertuigen klant" "klant,frontend,backend,grootte: S" "$S5" "B" "K10 · Profiel & abonnement" <<'EOF'
### Acceptatiecriteria
- [ ] Eigen gegevens bekijken en aanpassen
- [ ] Abonnementsinfo (status, geldig tot, oproepen x/3)
- [ ] Voertuig toevoegen
EOF

# ================================================================ SPRINT 6
issue "Security-check: XSS, SQL-injectie en rollen" "security,grootte: M" "$S6" "D" <<'EOF'
### Omschrijving
De red flags uit de briefing nakijken in het hele project.

### Acceptatiecriteria
- [ ] Geen enkele query in een pagina of AJAX-bestand: alles in `classes/`
- [ ] Overal prepared statements
- [ ] Alle output van gebruikersdata via `htmlspecialchars()`, getest met `<script>alert(1)</script>` in een veld
- [ ] Elke pagina en elk AJAX-endpoint controleert de rol
EOF

issue "Responsive en toegankelijkheid" "frontend,grootte: S" "$S6" "D" <<'EOF'
### Acceptatiecriteria
- [ ] Mobiele schermen werken van 360 tot 430px, admin vanaf 1024px
- [ ] Elke input heeft een `<label>`, zichtbare focus, voldoende contrast
EOF

issue "Videoscenario testen op de live URL" "setup,grootte: S" "$S6" "B" <<'EOF'
### Omschrijving
Het volledige scenario van de video testen op de **live** URL door iemand die het niet zelf bouwde. Bugs → nieuw issue (Bug-template).

### Acceptatiecriteria
- [ ] Admin logt in en wacht op oproepen
- [ ] Admin voert een nieuwe klant in en activeert hem
- [ ] Klant logt in en doet een oproep
- [ ] Admin ziet hem live en stuurt een dépanneur
- [ ] Dépanneur: vertrekken → ter plaatse → afsluiten; klant ziet het live
- [ ] Testaccounts admin@admin.com / Admin en user@user.com / User werken online
EOF

issue "Demovideo opnemen (max. 5 min, unlisted)" "docs,grootte: S" "$S6" "LEIDER" <<'EOF'
### Acceptatiecriteria
- [ ] Start op de **live URL**
- [ ] Volgt het scenario uit de briefing, met uitleg wat er gebeurt
- [ ] Max. 5 minuten, unlisted op YouTube/Vimeo, link in README + feedback-dashboard
EOF

issue "README, links en feedback-dashboard" "docs,grootte: S" "$S6" "LEIDER" <<'EOF'
### Acceptatiecriteria
- [ ] README: live URL, projectbord, video, testaccounts, installatie
- [ ] Feedback-dashboard: public repo + public projectbord + public live URL + video
- [ ] Alle issues gesloten of bewust verplaatst; het bord is up-to-date
EOF

issue "Verdeling eindfactuur €10.000 bespreken" "docs,grootte: S" "$S6" "LEIDER" <<'EOF'
### Omschrijving
De docent vraagt hoe we een eindfactuur van €10.000 zouden verdelen en waarom. Eerst samen bespreken, dan insturen.

### Acceptatiecriteria
- [ ] Bespreking gehouden met het hele team (zie `docs/TAAKVERDELING.md`)
- [ ] Verdeling + motivatie genoteerd (verwijs naar de gesloten issues per persoon)
- [ ] Iedereen gaat akkoord
EOF

echo ""
echo "✅ Klaar! $(gh repo view --json url --jq .url)/issues"
echo "   Vergeet niet: issues aan het projectbord toevoegen (of zet 'Auto-add to project' aan)."
