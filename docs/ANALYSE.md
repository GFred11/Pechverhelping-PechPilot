# Analyse: vragen aan de klant (docent)

De briefing is bewust vaag: "ga voldoende in gesprek". Stel deze vragen en noteer de antwoorden.
Wat we nu aannemen staat telkens bij **Aanname**: klopt dat niet, dan passen we de issues aan.

## Klanten
1. Kan een klant zichzelf inschrijven (aanvraag), of voert **enkel** een medewerker klanten in?
   **Aanname:** enkel de medewerker voert in en activeert (zo staat het in het videoscenario).
2. Wanneer is een klant "geactiveerd": na betaling, of gewoon als de medewerker op "activeren" klikt?
   **Aanname:** de medewerker klikt op activeren, de factuur van €242 wordt dan aangemaakt.
3. Moet er een echte online betaling zijn?
   **Aanname:** nee, betaling wordt gesimuleerd/geregistreerd door de medewerker.
4. Mag een klant meerdere voertuigen hebben op 1 abonnement?
   **Aanname:** ja (tabel `subscription_vehicle`).
5. Wat gebeurt er na 1 jaar: automatisch verlengen of verloopt het?

## Oproepen
6. Telt "max. 3 oproepen per jaar" per abonnementsjaar of per kalenderjaar?
   **Aanname:** per abonnementsjaar.
7. Telt een geannuleerde oproep mee voor de 3?
   **Aanname:** nee.
8. Is de €80 incl. of excl. btw?
   **Aanname:** incl. btw.
9. Welke gegevens heeft de dépanneur nodig? (locatie, voertuig, probleem, telefoon…) Moet de locatie via gps?

## Medewerker / admin en dépanneur
10. Is de "medewerker (admin)" dezelfde persoon als de dépanneur, of een aparte rol?
    **Aanname:** aparte rollen. De admin/medewerker stuurt uit, de dépanneur rijdt en sluit het dossier af.
11. Kiest de admin de dépanneur, of mogen dépanneurs zelf een oproep aannemen?
    **Aanname:** de admin wijst toe (zo staat het in het videoscenario).
12. Wordt de €100 per oproep automatisch als kost geboekt, en moet het betalen ervan aan de dépanneur in de app?

## Overzicht & winst
13. Welke cijfers wil het bedrijf zien? Per maand of per jaar? Omzet excl. btw?
14. Moeten facturen als PDF downloadbaar zijn?

## Oplevering
15. Is er een schoolserver om op te hosten, of kiezen we zelf?
16. Moet de dépanneur ook in de video, of enkel admin en klant?

---

## Antwoorden van de docent

_Datum gesprek:_

| # | Antwoord |
|---|---|
|  |  |
