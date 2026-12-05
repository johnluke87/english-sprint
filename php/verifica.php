<?php
// English Sprint: pagina pubblica di verifica dell'attestato (verifica.php?c=CODICE), con anteprima per LinkedIn
require __DIR__ . '/lib/extra.php';
$c = eng_cert_get(strtoupper((string) ($_GET['c'] ?? '')));
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
if (!$c) { http_response_code(404); }
$d = $c ? $c['d'] : [];
$url = $c ? ENG_BASE . 'verifica.php?c=' . $c['id'] : ENG_BASE;
$titolo = $c ? eng_h($c['name']) . ' ha completato English Sprint' : 'Attestato non trovato';
$desc = $c ? $d['lessons'] . ' lezioni di inglese per il lavoro, ' . number_format((int) $d['words'], 0, ',', '.') . ' parole, circa ' . $d['hours'] . ' ore di studio. Attestato verificato · Kindware Lab' : 'Il codice non corrisponde a nessun attestato.';
?><!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $titolo ?></title>
<meta name="robots" content="noindex, nofollow">
<meta property="og:type" content="website"><meta property="og:site_name" content="English Sprint">
<meta property="og:title" content="<?= $titolo ?>"><meta property="og:description" content="<?= eng_h($desc) ?>">
<meta property="og:url" content="<?= eng_h($url) ?>"><meta property="og:image" content="<?= ENG_BASE ?>og-attestato.png">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image">
<style>body{margin:0;background:#f6f1e7;color:#14213d;font:18px/1.6 system-ui,-apple-system,Segoe UI,sans-serif}main{max-width:640px;margin:8vh auto;padding:0 20px}
.c{background:#fff;border:2px solid #14213d;border-radius:16px;padding:28px;box-shadow:6px 6px 0 #c68c1f}h1{font:700 30px/1.2 Georgia,serif;margin:.2em 0}.ok{color:#17703a;font-weight:700}
dl{display:grid;grid-template-columns:auto 1fr;gap:6px 16px;margin:18px 0}dt{color:#555}dd{margin:0;font-weight:600}a.b{display:inline-block;background:#14213d;color:#fff;padding:12px 18px;border-radius:10px;text-decoration:none;margin:4px 6px 4px 0}a.b:focus,a.b:hover{outline:3px solid #c68c1f}small{color:#555}</style></head>
<body><main><div class="c">
<?php if ($c): ?>
<p class="ok">✓ Attestato verificato</p>
<h1><?= eng_h($c['name']) ?></h1>
<p>ha completato il corso gratuito <b>English Sprint – inglese per il lavoro</b>.</p>
<dl><dt>Lezioni</dt><dd><?= (int) $d['lessons'] ?> su <?= ENG_LESSONS ?></dd><dt>Parole ed espressioni</dt><dd><?= number_format((int) $d['words'], 0, ',', '.') ?></dd>
<dt>Ore di studio</dt><dd>circa <?= (int) $d['hours'] ?></dd><dt>Giorni di studio</dt><dd><?= (int) $d['days'] ?></dd>
<dt>Periodo</dt><dd><?= eng_it_date($d['since']) ?> – <?= eng_it_date($d['until']) ?></dd><dt>Emesso il</dt><dd><?= eng_it_date(substr($c['created'], 0, 10)) ?></dd><dt>Codice</dt><dd><?= eng_h($c['id']) ?></dd></dl>
<p><a class="b" href="attestato.php?c=<?= eng_h($c['id']) ?>">Apri il PDF</a> <a class="b" href="./">Prova English Sprint</a></p>
<p><small>È un attestato di frequenza e impegno: i dati vengono dall'app di chi lo ha ricevuto. Non è una certificazione ufficiale di livello linguistico.</small></p>
<?php else: ?>
<h1>Attestato non trovato</h1><p>Controlla il codice: sono 10 tra lettere e numeri.</p><p><a class="b" href="./">Vai a English Sprint</a></p>
<?php endif; ?>
</div></main></body></html>
