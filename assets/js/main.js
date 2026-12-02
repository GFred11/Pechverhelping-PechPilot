// Algemene JavaScript. Zet code per feature liefst in een eigen bestand
// (bv. assets/js/status-volgen.js) zodat iedereen in zijn eigen bestand werkt.
//
// AJAX-patroon dat we overal gebruiken:
//
// const response = await fetch('../ajax/oproep-status.php?id=12');
// const data = await response.json();          // PHP: echo json_encode([...]);
// document.querySelector('#status').textContent = data.status;
