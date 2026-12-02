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
3. Importeer `database/schema.sql` + `seed.sql` in phpMyAdmin.
4. Surf naar `http://localhost/pechverhelping/`. Zie je de gele knop? Dan werkt je setup.

---

## 4. De workflow (de AI-workflow uit de les)

```
issue (assigned aan 1 persoon) → branch → commits → push → pull request (closes #nr) → review → merge → Done
```

### a. Issue nemen
Open je issue, controleer dat **jij** de assignee bent en sleep het op het bord naar **In progress**.
Mag je AI gebruiken? Ja, maar de specificatie staat in het issue en het werk gebeurt op een branch.

### b. Eerst de nieuwste main ophalen
```bash
git checkout main
git pull
```

### c. Branch per issue
Naam = `type/nummer-korte-naam`:
```bash
git checkout -b feat/24-pech-melden-opslaan
```

### d. Committen met conventional commits (verplicht vanaf dag 1)
Vorm: **`type(scope): wat je deed`**, kort, kleine letters, in het Engels of Nederlands (kies samen 1 taal).

| type | wanneer | voorbeeld |
|---|---|---|
| `feat` | nieuwe functie | `feat(klant): pech melden opslaan als AssistanceCall` |
| `fix` | bug opgelost | `fix(login): inactieve klant kan niet meer inloggen` |
| `style` | enkel CSS/opmaak | `style: knoppen volgens design system` |
| `refactor` | code herschikt, zelfde werking | `refactor(user): query verplaatst naar User-klasse` |
| `docs` | README, uitleg | `docs: testaccounts in README` |
| `chore` | setup, config | `chore: autoload in bootstrap` |
| `test` | testen | `test: videoscenario op live URL` |

Scopes die we gebruiken: `klant`, `depanneur`, `admin`, `db`, `oop`, `ajax`, `css`.

```bash
git add .
git commit -m "feat(klant): formulier pech melden"
```

Commit **vaak** (elke stap die werkt), niet 1 grote commit op het einde.

### e. Pushen en pull request
```bash
git push -u origin feat/24-pech-melden-opslaan
```
Op GitHub: **Compare & pull request**. Titel = conventional commit. In de beschrijving: **`Closes #24`**, dan schuift het issue na de merge automatisch naar **Done**. Kies een reviewer.

### f. Review en merge
De reviewer test lokaal (`git fetch` → `git checkout feat/24-…`), keurt goed en klikt **Squash and merge** (de titel blijft dan een nette conventional commit). Daarna **Delete branch**.

---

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

1. **1 issue = 1 assignee = 1 branch = 1 pull request.**
2. **Nooit** rechtstreeks op `main`.
3. **Conventional commits**, elke keer.
4. `git pull` op main vóór je een nieuwe branch maakt.
5. Bord **altijd up-to-date**: sleep je kaart zelf mee.
6. Geen wachtwoorden pushen (`config.php` staat in `.gitignore`).
7. Kleuren enkel via `var(--…)`.
8. Pull requests worden **binnen 24 uur** gereviewd.
9. Vast? Comment op het issue, dan ziet iedereen het.
10. Bug of nieuw idee? **Maak een issue**, ook als je het zelf oplost (dat telt mee!).
