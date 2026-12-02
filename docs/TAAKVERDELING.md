# Taakverdeling: voorstel om te bespreken

We zijn met 4. Hieronder staat een **voorstel**: wie wat doet, beslissen we samen. Daarna vult de projectleider de GitHub-namen in bovenaan `scripts/maak-issues.sh`, zodat elk issue meteen aan één persoon hangt.

## Waarom zo verdelen?

- **Per deel van de app** en niet "iemand doet alle CSS": zo leert iedereen HTML, CSS, PHP-OOP én AJAX.
- **Iedereen heeft precies 1 AJAX-feature** (verplicht volgens de briefing).
- **Iedereen heeft ruim meer dan 5 issues** (minimum voor 10/20).
- **Kleine issues** (S = 1 punt, een paar uur · M = 2 punten, ± een dag). Elk pakket is ± 16 punten.
- **Sprints van 1 week**, elke sprint eindigt met iets dat je kan **demonstreren**. De volgorde volgt het videoscenario.

## De 4 pakketten

| Pakket | Waarover | Issues | Punten | AJAX-feature |
|---|---|---|---|---|
| **A** Accounts & klantbeheer *(+ projectleider)* | login, rollen, klant invoeren en activeren, klantenoverzicht + bord, analyse, README, video, eindfactuur | 6 + 5 | 11 + 5 = 16 | klant activeren zonder herladen |
| **B** Klant: pech melden | CSS-componenten, home, pech melden, €80-regel, status volgen, facturen, profiel | 13 | 16 | klant volgt de status live |
| **C** Dépanneur + online | tokens, layouts, live zetten (hosting), oproepen, vertrekken, ter plaatse, dossier afsluiten, uitbetalingen, dépanneursoverzicht | 11 | 16 | beschikbaar-toggle |
| **D** Database, OOP & dispatch | schema, testdata, OOP-basis, klassen, inkomende oproepen, dépanneur uitsturen, dashboard winst, security, responsive | 10 | 16 | inkomende oproepen live |

Labels `pakket A/B/C/D` staan op elk issue, zodat je op het bord kunt filteren.

## Sprints: wat is er af na elke week?

| Sprint | Demo op het einde van de week |
|---|---|
| 0 · Setup | Iedereen draait het project lokaal, database en CSS-basis staan, de lege site staat online |
| 1 · Inloggen & OOP-basis | Inloggen als admin en als klant, elke rol ziet zijn eigen layout |
| 2 · Klant wordt actief | Admin voert een klant in en activeert hem, klant ziet zijn lidkaart |
| 3 · Pech melden | Klant meldt pech (ook 4e oproep = €80), admin ziet hem live binnenkomen |
| 4 · Dispatch & afsluiten | Admin stuurt een dépanneur, die vertrekt, is ter plaatse en sluit af, de klant volgt live |
| 5 · Overzichten & winst | Dashboard met winst, klanten- en dépanneursoverzicht, facturen |
| 6 · Afwerking & oplevering | Security, responsive, live getest, video, README, eindfactuur |

**Tip:** wacht niet op andermans backend. Bouw je scherm eerst in **HTML + CSS met nepdata** en koppel daarna de klasse.

**Blokkeert de rest, dus eerst afwerken:** schema.sql (D) · OOP-basis (D) · tokens + layouts (C) · knoppen/inputs (B) · login (A).

## Eindfactuur €10.000: zo kunnen jullie het bespreken

De docent wil een verdeling **met motivatie**, besproken vóór het insturen. Een paar eerlijke manieren om te vergelijken:

1. **Gelijk verdeeld** (4 × €2.500): als iedereen ongeveer evenveel en even goed werk geleverd heeft.
2. **Volgens punten**: tel de punten (S = 1, M = 2) van de issues die iemand **effectief gesloten** heeft. Bv. 16 / 64 punten = 25% = €2.500. Het bord toont dit objectief.
3. **Punten + extra rollen**: bv. 90% volgens punten en 10% voor extra verantwoordelijkheid (projectleiding, reviews, deploy, helpen van anderen).

Bespreek ook: zijn er issues die veel langer duurden dan gepland? Heeft iemand werk van een ander overgenomen? Hoe tellen bugfixes en reviews mee? Noteer de afspraak **nu al**, niet pas op het einde.

## Te bespreken in de groep

- [ ] Wie neemt welk pakket? Wie is projectleider? (voorstel: projectleider = pakket A)
- [ ] Taal van commits en code (Nederlands of Engels)?
- [ ] Hoe vaak een korte stand-up? (bv. 10 min na de les: wat deed ik, wat ga ik doen, waar zit ik vast?)
- [ ] Startdatum sprint 1 en de deadline: ____
- [ ] Hoe verdelen we de eindfactuur? (zie hierboven)
