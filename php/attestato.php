<?php
// English Sprint: il PDF dell'attestato (attestato.php?c=CODICE)
require __DIR__ . '/lib/extra.php';
$c = eng_cert_get(strtoupper((string) ($_GET['c'] ?? '')));
if (!$c) { http_response_code(404); exit('Attestato non trovato'); }
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="attestato-english-sprint-' . $c['id'] . '.pdf"');
header('X-Robots-Tag: noindex');
echo eng_pdf($c);
