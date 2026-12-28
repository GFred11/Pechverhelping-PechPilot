# Werkwijze: hoe we samenwerken

Lees dit één keer helemaal. Daarna is het een spiekbriefje.
**Belangrijk voor de punten:** "Staat het niet in de planning, dan is het niet gebeurd." Enkel taken die via een issue opgelost zijn en op het projectbord staan, tellen mee.

---

## 1. Eenmalig installeren (iedereen)

| Tool | Waarvoor | Link |
|---|---|---|
| Git | versiebeheer | https://git-scm.com (Windows: standaardopties, je krijgt er **Git Bash** bij) |
| VS Code | code schrijven | https://code.visualstudio.com |
| XAMPP / Laragon / MAMP | PHP + MySQL lokaal | https://www.apachefriends.org |
| GitHub-account | samenwerken | https://github.com |
| GitHub CLI *(enkel de projectleider)* | issues via script | https://cli.github.com |

Stel één keer je naam in (Git Bash / Terminal):

```bash
git config --global user.name "Voornaam Achternaam"
git config --global user.email "jouw-github-mail@example.com"
```

---

## 2. Repo en bord opzetten (projectleider, 1x)

1. **Repo**: GitHub → **New repository** → `pechverhelping` → **Public** (verplicht) → *Create* (zonder README).
2. **Teamleden**: *Settings → Collaborators → Add people*, de anderen moeten de mail **accepteren**.
3. **Startbestanden pushen**: pak de zip uit, ga in Git Bash naar de map `pechverhelping` en doe:
   ```bash
   git init
   git add .
   git commit -m "chore: startstructuur project"
   git branch -M main
   git remote add origin https://github.com/JOUW-NAAM/pechverhelping.git
   git push -u origin main
   ```
4. **Projectbord**: je profiel → *Projects* → **New project** → *Board* → naam "PechPilot".
   - *Settings* → **Visibility: Public** (verplicht)
   - Kolommen: **Todo · In progress · Review · Done**
   - *Workflows* (⋯ rechtsboven): zet **Auto-add to project** aan (filter `is:issue,pr`, repo pechverhelping) en controleer dat **Item closed → Done** en **Pull request merged → Done** aan staan
   - Koppel het project aan de repo: repo → tabblad *Projects* → *Link a project*
5. **Issues aanmaken**: vul eerst bovenaan `scripts/maak-issues.sh` de GitHub-namen in (na jullie bespreking), dan:
   ```bash
   gh auth login
   bash scripts/maak-issues.sh
   ```
6. **main beschermen**: *Settings → Branches → Add rule* → `main` → **Require a pull request before merging**.
7. Links (repo + bord + live URL) in het **feedback-dashboard** invullen.

---

## 3. Project ophalen (iedereen, 1x)

1. VS Code → `Ctrl+Shift+P` → **Git: Clone** → plak de repo-URL → kies de `htdocs`-map (bv. `C:\xampp\htdocs`).
2. Kopieer `includes/config.example.php` → `includes/config.php` en vul je gegevens in.
3. Importeer `database/schema.sql` + `seed.sql` in phpMyAdmin. `schema.sql` verwijdert geen bestaande tabellen; importeer `seed.sql` slechts één keer in een lege database.
4. Surf naar `http://localhost/pechverhelping/`. Zie je de gele knop? Dan werkt je setup.

---

## 4. De workflow van de leerkracht (issue → branch → pull request)

Iedereen werkt **minstens 3, liefst 5 issues** volledig via deze workflow uit. De volledige uitleg van de leerkracht: https://claude.ai/artifact/QSuPHjZCkgc7GigccTq1FU

```
issue (template) → branch naam/issueN → commits "Refs #N" → laatste commit "Fixes #N" + reflectie → pull request → merge → Done
```

### a. Issue aanmaken met het template (vóór je codeert)
**Issues → New issue → 🧩 Nieuwe taak / feature.** Vul **alles zelf** in, in je eigen woorden:
- 🎯 wat je wil bereiken
- 🧠 welke OOP-concepten erbij komen kijken
- 📂 welke bestanden je maakt of aanpast
- ✅ wanneer het klaar is (checklist)
- 🤖 je eerste prompt voor de AI
- ❓ wat je nog niet weet

Assign jezelf, het issue komt automatisch op het bord. Zet het op **In progress**.

> **De 45 issues uit de planning** (met labels `pakket A/B/C/D`) zijn de backlog: ze tonen wat er gebouwd moet worden. Begin je aan zo'n taak? Maak dan een **nieuw issue met het template**, zet in je doel "Vervangt #X", en sluit #X met de opmerking "Vervangen door #Y". Zo is elk uitgewerkt issue jouw eigen plan.

### b. Branch maken
```bash
git switch main
git pull
git switch -c naam/issueN        # bv. godfred/issue52
```

### c. Werken met de AI (in kleine stappen)
- Start je prompt **altijd met het issuenummer**: "Werk aan issue #52. …" (de AI volgt `AGENTS.md`)
- Laat de AI uitleggen wat hij verandert en waarom. Lees mee en test zelf in de browser.
- Commit vaak. **Elke commit bevat `Refs #N`:**
```bash
git add .
git commit -m "feat(klant): formulier pech melden" -m "Refs #52"
```

### d. Afsluiten met reflectie
Is het af? Zeg tegen de AI dat je het issue wil sluiten. De AI stelt je **4 vragen, één per keer**, en schrijft je **eigen** antwoorden in de laatste commit:
```
feat(klant): pech melden opslaan als AssistanceCall

Fixes #52

Geleerd: ...
AI hielp: ...
Bijgestuurd: ...
Volgende keer: ...
```
Zonder AI kan het ook: `git commit` (zonder `-m`) opent een editor waarin je dit bericht typt.

### e. Pull request en merge
```bash
git push -u origin naam/issueN
```
GitHub → **Compare & pull request** → beschrijving invullen met **`Fixes #N`** → teamlid als **Reviewer** → na goedkeuring **Merge**. Het issue sluit en de kaart schuift naar **Done**.

### f. Opruimen
```bash
git switch main
git pull
git branch -D naam/issueN
```

## 5. Code-afspraken (red flags van de docent vermijden)

### OOP: geen queries in pagina's
Elke tabel krijgt een klasse in `classes/`. Een pagina roept **enkel methodes** op.

```php
<?php
// classes/Vehicle.php
class Vehicle
{
    private ?int $id = null;
    private int $customerId;
    private string $licencePlate;

    public function getLicencePlate(): string
    {
        return $this->licencePlate;
    }

    public function setLicencePlate(string $plate): void
    {
        $plate = strtoupper(trim($plate));
        if ($plate === '') {
            throw new Exception('Nummerplaat mag niet leeg zijn.');
        }
        $this->licencePlate = $plate;
    }

    // … andere getters/setters

    public function save(): void
    {
        $stmt = Db::getConnection()->prepare(
            'INSERT INTO vehicle (fk_customer_id, licence_plate) VALUES (:customer, :plate)'
        );
        $stmt->bindValue(':customer', $this->customerId);
        $stmt->bindValue(':plate', $this->licencePlate);
        $stmt->execute();
    }

    public static function findByCustomer(int $customerId): array
    {
        $stmt = Db::getConnection()->prepare('SELECT * FROM vehicle WHERE fk_customer_id = :id');
        $stmt->bindValue(':id', $customerId);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
```

```php
<?php
// klant/voertuig-toevoegen.php
require_once __DIR__ . '/../bootstrap.php';

if (!empty($_POST)) {
    try {
        $vehicle = new Vehicle();
        $vehicle->setLicencePlate($_POST['plate']);
        // …
        $vehicle->save();
        header('Location: profiel.php');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!-- HTML hieronder -->
<?php if (isset($error)): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
```

> Volgt de les een iets andere structuur (bv. setters die `$this` teruggeven)? **Volg de les.** Spreek dat dan samen af en pas dit voorbeeld aan.

### Veiligheid
- **SQL-injectie**: altijd `prepare()` + `:placeholders`, nooit `"... WHERE id = $id"`.
- **XSS**: alles wat van een gebruiker komt, toon je met `htmlspecialchars()`.
- **Rollen**: elke pagina en elk AJAX-bestand controleert of de juiste rol ingelogd is.

### AJAX (iedereen minstens 1)
```php
<?php
// ajax/oproep-status.php
require_once __DIR__ . '/../bootstrap.php';
header('Content-Type: application/json');

$call = AssistanceCall::findById((int) $_GET['id']);
// … controleer dat deze oproep van de ingelogde klant is
echo json_encode(['status' => $call->getStatus()]);
```
```js
// assets/js/status-volgen.js
async function haalStatus() {
    const res = await fetch(`../ajax/oproep-status.php?id=${oproepId}`);
    const data = await res.json();
    document.querySelector('#status').textContent = data.status;
}
setInterval(haalStatus, 5000);
```

---

## 6. Merge-conflict?

```bash
git checkout main && git pull
git checkout feat/24-pech-melden-opslaan
git merge main
```
VS Code kleurt de conflicten: kies **Accept Current / Incoming / Both**, sla op, dan:
```bash
git add .
git commit -m "chore: merge-conflict met main opgelost"
git push
```
**Voorkomen:** werk in je eigen bestanden. Moet je een gedeeld bestand aanpassen (`components.css`, `includes/…`, `schema.sql`, een klasse van iemand anders)? Meld het eerst in de groepschat.

---

## 7. Online zetten (deploy)

_Vult wie het issue "Hosting kiezen" doet in: hoe upload je (FTP / Git), waar staat de online `config.php`, hoe update je de online database?_

---

## 8. Afspraken

1. **Geen code zonder issue** (met het template). 1 issue = 1 assignee = 1 branch = 1 pull request.
2. **Nooit** rechtstreeks op `main`.
3. **Conventional commits** + `Refs #N`, elke keer. Laatste commit: `Fixes #N` + reflectie.
4. `git pull` op main vóór je een nieuwe branch maakt.
5. Bord **altijd up-to-date**: sleep je kaart zelf mee.
6. Geen wachtwoorden pushen (`config.php` staat in `.gitignore`).
7. Kleuren enkel via `var(--…)`.
8. Pull requests worden **binnen 24 uur** gereviewd.
9. Vast? Comment op het issue, dan ziet iedereen het.
10. Bug of nieuw idee? **Maak een issue**, ook als je het zelf oplost (dat telt mee!).
