<?php
// English Sprint: conferma o disattiva il promemoria (promemoria.php?t=TOKEN&a=ok|stop)
require __DIR__ . '/lib/extra.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
$t = (string) ($_GET['t'] ?? '');
$a = (string) ($_GET['a'] ?? '');
$msg = 'Link non valido.';
if (preg_match('/^[a-f0-9]{32}$/', $t)) {
    $db = eng_db();
    if ($a === 'ok') {
        $db->prepare('UPDATE eng_remind SET confirmed = 1 WHERE token = ?')->execute([$t]);
        $ex = $db->prepare('SELECT 1 FROM eng_remind WHERE token = ?'); $ex->execute([$t]);
        if ($ex->fetchColumn()) $msg = 'Promemoria attivato ✓ Ti scrivo solo nei giorni in cui non hai ancora studiato.';
    } elseif ($a === 'stop') {
        $db->prepare('DELETE FROM eng_remind WHERE token = ?')->execute([$t]);
        $msg = 'Promemoria disattivato e indirizzo cancellato. Buono studio!';
    }
}
?><!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Promemoria – English Sprint</title></head>
<body style="font:18px/1.6 system-ui,sans-serif;color:#14213d;max-width:560px;margin:12vh auto;padding:0 20px"><h1>English Sprint</h1><p><?= eng_h($msg) ?></p><p><a href="./" style="color:#14213d">Torna al corso</a></p></body></html>
