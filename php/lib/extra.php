<?php
// English Sprint: attestato finale (PDF + pagina di verifica) e promemoria quotidiano.
// Tabelle nel DB del sito (si creano da sole): eng_cert, eng_remind. Nessun dato di studio dettagliato: solo il riepilogo.
declare(strict_types=1);

require_once __DIR__ . '/../../portal/lib.php';

const ENG_BASE = 'https://kindwarelab.it/english-sprint/';
const ENG_LESSONS = 60;

function eng_db(): PDO
{
    static $db = null;
    if ($db) return $db;
    $db = portal_db();
    $db->exec("CREATE TABLE IF NOT EXISTS eng_cert (
        id CHAR(10) NOT NULL PRIMARY KEY, name VARCHAR(80) NOT NULL, data TEXT NOT NULL,
        created DATETIME NOT NULL, ip CHAR(16) NOT NULL, KEY ip (ip, created)
    ) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS eng_remind (
        id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, hour TINYINT NOT NULL DEFAULT 19,
        token CHAR(32) NOT NULL, confirmed TINYINT NOT NULL DEFAULT 0, streak INT NOT NULL DEFAULT 0,
        last_day DATE NULL, last_sent DATE NULL, created DATETIME NOT NULL, KEY hour (confirmed, hour)
    ) DEFAULT CHARSET=utf8mb4");
    return $db;
}

function eng_h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function eng_it_date(string $ymd): string
{
    $t = strtotime($ymd);
    return $t ? date('d/m/Y', $t) : '';
}

// ---------- attestato ----------
function eng_cert_create(array $in): array
{
    $name = trim(preg_replace('/\s+/u', ' ', (string) ($in['name'] ?? '')));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 60 || preg_match('/[<>\/\\\\@:;{}=]|https?/iu', $name)) {
        return ['error' => 'Scrivi nome e cognome (da 2 a 60 lettere, senza link).'];
    }
    $lessons = (int) ($in['lessons'] ?? 0);
    if ($lessons < ENG_LESSONS) return ['error' => 'L\'attestato si ottiene dopo tutte le ' . ENG_LESSONS . ' lezioni.'];
    $since = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['since'] ?? '')) ? $in['since'] : date('Y-m-d');
    $data = [
        'lessons' => ENG_LESSONS,
        'words' => max(0, min(5000, (int) ($in['words'] ?? 0))),
        'hours' => max(1, min(2000, (int) round(((int) ($in['minutes'] ?? 0)) / 60))),
        'days' => max(1, min(800, (int) ($in['days'] ?? 1))),
        'best' => max(0, min(800, (int) ($in['best'] ?? 0))),
        'since' => $since,
        'until' => date('Y-m-d'),
    ];
    $ip = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|eng-cert'), 0, 16);
    $db = eng_db();
    $st = $db->prepare('SELECT COUNT(*) FROM eng_cert WHERE ip = ? AND created > (NOW() - INTERVAL 1 DAY)');
    $st->execute([$ip]);
    if ((int) $st->fetchColumn() >= 5) return ['error' => 'Troppi attestati oggi da questa rete: riprova domani.'];
    $al = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $id = '';
    for ($i = 0; $i < 10; $i++) $id .= $al[random_int(0, strlen($al) - 1)];
    $db->prepare('INSERT INTO eng_cert (id, name, data, created, ip) VALUES (?, ?, ?, NOW(), ?)')
        ->execute([$id, $name, json_encode($data), $ip]);
    return eng_cert_links($id, $name);
}

function eng_cert_links(string $id, string $name): array
{
    $verifica = ENG_BASE . 'verifica.php?c=' . $id;
    $li = 'https://www.linkedin.com/profile/add?startTask=CERTIFICATION_NAME&name=' . rawurlencode('English Sprint – inglese per il lavoro (60 lezioni)')
        . '&organizationName=' . rawurlencode('Kindware Lab') . '&issueYear=' . date('Y') . '&issueMonth=' . (int) date('n')
        . '&certUrl=' . rawurlencode($verifica) . '&certId=' . $id;
    return ['id' => $id, 'name' => $name, 'verifica' => $verifica, 'pdf' => ENG_BASE . 'attestato.php?c=' . $id, 'linkedin' => $li];
}

function eng_cert_get(string $id): ?array
{
    if (!preg_match('/^[A-Z2-9]{10}$/', $id)) return null;
    $st = eng_db()->prepare('SELECT * FROM eng_cert WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (!$r) return null;
    $r['d'] = json_decode($r['data'], true) ?: [];
    return $r;
}

// PDF scritto a mano (A4 orizzontale, font standard): niente librerie. Ritorna i byte.
function eng_pdf(array $c): string
{
    static $W = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,
        667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,
        556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    $enc = fn(string $s) => iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $s) ?: $s;
    $width = function (string $s, float $size, bool $bold) use ($W, $enc): float {
        $w = 0;
        foreach (str_split($enc($s)) as $ch) { $o = ord($ch); $w += ($o >= 32 && $o <= 126) ? $W[$o - 32] : 556; }
        return $w * $size / 1000 * ($bold ? 1.07 : 1);
    };
    $esc = fn(string $s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $enc($s));
    $PW = 842; $PH = 595;
    $o = '';
    $text = function (string $s, float $x, float $y, float $size, bool $bold = false, string $rgb = '0.08 0.13 0.24', bool $center = true) use (&$o, $esc, $width): void {
        if ($center) $x -= $width($s, $size, $bold) / 2;
        $o .= sprintf("BT /%s %.1f Tf %s rg %.1f %.1f Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $rgb, $x, $y, $esc($s));
    };
    $line = function (float $x1, float $y1, float $x2, float $y2, float $w, string $rgb) use (&$o): void {
        $o .= sprintf("%.2f w %s RG %.1f %.1f m %.1f %.1f l S\n", $w, $rgb, $x1, $y1, $x2, $y2);
    };
    $rect = function (float $x, float $y, float $w, float $h, float $lw, string $rgb) use (&$o): void {
        $o .= sprintf("%.2f w %s RG %.1f %.1f %.1f %.1f re S\n", $lw, $rgb, $x, $y, $w, $h);
    };
    $navy = '0.08 0.13 0.24'; $gold = '0.78 0.55 0.12'; $grey = '0.35 0.38 0.45';
    $o .= "0.99 0.97 0.93 rg 0 0 $PW $PH re f\n";
    $rect(24, 24, $PW - 48, $PH - 48, 3, $navy);
    $rect(33, 33, $PW - 66, $PH - 66, 0.8, $gold);
    $cx = $PW / 2;
    $text('KINDWARE LAB', $cx, 505, 12, true, $gold);
    $text('Attestato di completamento', $cx, 462, 34, true, $navy);
    $line($cx - 60, 446, $cx + 60, 446, 1.2, $gold);
    $text('si attesta che', $cx, 410, 14, false, $grey);
    $name = $c['name'];
    $size = 44;
    while ($width($name, $size, true) > 640 && $size > 20) $size -= 2;
    $text($name, $cx, 360, $size, true, $navy);
    $line($cx - 220, 348, $cx + 220, 348, 0.6, $navy);
    $d = $c['d'];
    $text('ha completato il corso «English Sprint – inglese per il lavoro»:', $cx, 312, 16, false, $navy);
    $text($d['lessons'] . ' lezioni, ' . number_format((int) $d['words'], 0, ',', '.') . ' parole ed espressioni, circa ' . $d['hours'] . ' ore di studio in ' . $d['days'] . ' giorni.', $cx, 288, 16, false, $navy);
    $text('Periodo: dal ' . eng_it_date($d['since']) . ' al ' . eng_it_date($d['until']) . ($d['best'] >= 3 ? ' · serie più lunga: ' . $d['best'] . ' giorni di fila' : ''), $cx, 262, 13, false, $grey);
    $text('Corso gratuito di inglese per mail, telefonate e riunioni di lavoro: grammatica, parlato, scrittura e ripasso.', $cx, 232, 11, false, $grey);
    $text('Attestato di frequenza e impegno. Non è una certificazione ufficiale di livello linguistico (QCER).', $cx, 216, 10, false, $grey);
    $code = $c['id'];
    $url = ENG_BASE . 'verifica.php?c=' . $code;
    $text('Codice ' . $code . ' · emesso il ' . eng_it_date(substr($c['created'], 0, 10)), $cx, 125, 12, true, $navy);
    $text('Verifica: ' . $url, $cx, 106, 11, false, '0.1 0.3 0.7');
    $text('kindwarelab.it', $cx, 70, 11, true, $gold);
    $lw = $width('Verifica: ' . $url, 11, false);
    $objs = [];
    $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objs[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
    $objs[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $PW $PH] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> /Annots [7 0 R] >>";
    $objs[4] = "<< /Length " . strlen($o) . " >>\nstream\n" . $o . "endstream";
    $objs[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objs[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
    $objs[7] = sprintf('<< /Type /Annot /Subtype /Link /Rect [%.1f 100 %.1f 118] /Border [0 0 0] /A << /S /URI /URI (%s) >> >>', $cx - $lw / 2, $cx + $lw / 2, $url);
    $objs[8] = '<< /Title (' . $esc('Attestato English Sprint – ' . $name) . ') /Producer (Kindware Lab) >>';
    $pdf = "%PDF-1.4\n";
    $off = [];
    foreach ($objs as $n => $body) { $off[$n] = strlen($pdf); $pdf .= "$n 0 obj\n$body\nendobj\n"; }
    $x = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    foreach ($off as $f) $pdf .= sprintf("%010d 00000 n \n", $f);
    $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R /Info 8 0 R >>\nstartxref\n$x\n%%EOF";
    return $pdf;
}

// ---------- promemoria ----------
function eng_remind_signup(string $email, int $hour): array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return ['error' => 'L\'indirizzo email non sembra giusto.'];
    $hour = max(6, min(23, $hour));
    $db = eng_db();
    $ip = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|eng-rem'), 0, 16);
    $st = $db->prepare('SELECT * FROM eng_remind WHERE email = ?');
    $st->execute([$email]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if ($r) {
        $db->prepare('UPDATE eng_remind SET hour = ? WHERE id = ?')->execute([$hour, $r['id']]);
        if ($r['confirmed']) return ['ok' => true, 'token' => $r['token'], 'confirmed' => true];
        $token = $r['token'];
    } else {
        $token = bin2hex(random_bytes(16));
        $db->prepare('INSERT INTO eng_remind (email, hour, token, created) VALUES (?, ?, ?, NOW())')->execute([$email, $hour, $token]);
    }
    require_once __DIR__ . '/../../../private/mailer.php';
    $link = ENG_BASE . 'promemoria.php?t=' . $token . '&a=ok';
    $html = '<p>Ciao! Hai chiesto il promemoria quotidiano di <b>English Sprint</b>.</p><p>Per attivarlo (alle ' . $hour . ':00 circa, solo nei giorni in cui non hai ancora studiato) tocca qui:</p>'
        . '<p><a href="' . $link . '" style="background:#14213d;color:#fff;padding:12px 18px;border-radius:8px;text-decoration:none">Attiva il promemoria</a></p>'
        . '<p style="color:#666;font-size:13px">Se non sei stato tu, ignora questa email: non succede niente.</p>';
    $ok = site_send_mail($email, 'Conferma il promemoria di English Sprint', $html, ['from_name' => 'English Sprint']);
    return $ok ? ['ok' => true, 'token' => $token, 'confirmed' => false] : ['error' => 'Non sono riuscito a spedire l\'email: riprova tra poco.'];
}

// Telegram (bot unico Kindware): l'utente è anonimo, il suo id è il token. Ritorna il link per collegare la chat.
function eng_tg_link(string $token, int $hour): array
{
    require_once __DIR__ . '/../../kindwarelab/bot/lib.php';
    if (!kw_bot_attivo()) return ['error' => 'Telegram al momento non è disponibile.'];
    $db = eng_db();
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) $token = bin2hex(random_bytes(16));
    $hour = max(6, min(23, $hour));
    $st = $db->prepare('SELECT id FROM eng_remind WHERE token = ?');
    $st->execute([$token]);
    if ($st->fetchColumn()) $db->prepare('UPDATE eng_remind SET hour = ? WHERE token = ?')->execute([$hour, $token]);
    else $db->prepare('INSERT INTO eng_remind (email, hour, token, confirmed, created) VALUES (?, ?, ?, 1, NOW())')->execute(['tg:' . $token, $hour, $token]);
    $r = kw_bot_codice('english-sprint', $token);
    return ['ok' => true, 'token' => $token, 'link' => $r['link'], 'collegato' => kw_bot_collegato('english-sprint', $token)];
}

// il browser avvisa: oggi si è studiato (così niente mail) e la serie è a N giorni
function eng_remind_ping(string $token, string $day, int $streak): void
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) return;
    eng_db()->prepare('UPDATE eng_remind SET last_day = ?, streak = ? WHERE token = ?')->execute([$day, max(0, min(2000, $streak)), $token]);
}

// chiamato dal cron ogni 15 minuti: spedisce i promemoria dell'ora corrente (Europe/Rome), uno al giorno
function eng_remind_cron(): string
{
    date_default_timezone_set('Europe/Rome');
    $db = eng_db();
    $st = $db->prepare('SELECT * FROM eng_remind WHERE confirmed = 1 AND hour <= ? AND hour >= ? AND (last_sent IS NULL OR last_sent < ?) AND (last_day IS NULL OR last_day < ?) AND created < (NOW() - INTERVAL 1 MINUTE) LIMIT 40');
    $oggi = date('Y-m-d');
    $st->execute([(int) date('G'), (int) date('G') - 2, $oggi, $oggi]);
    $n = 0;
    require_once __DIR__ . '/../../../private/mailer.php';
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        // se ieri non ha studiato la serie è già finita
        $ieri = date('Y-m-d', strtotime('-1 day'));
        $serie = ($r['last_day'] && $r['last_day'] >= $ieri) ? (int) $r['streak'] : 0;
        $db->prepare('UPDATE eng_remind SET last_sent = ? WHERE id = ?')->execute([$oggi, $r['id']]);
        $app = ENG_BASE . '#/';
        $stop = ENG_BASE . 'promemoria.php?t=' . $r['token'] . '&a=stop';
        if ($serie >= 1) {
            $subj = 'Giorno ' . ($serie + 1) . ' di English Sprint: tieni viva la serie';
            $msg = 'Sei a <b>' . $serie . ' ' . ($serie == 1 ? 'giorno' : 'giorni') . ' di fila</b>. Oggi bastano 5 minuti per arrivare a ' . ($serie + 1) . '.';
        } else {
            $subj = 'English Sprint: oggi si riparte da 5 minuti';
            $msg = 'Non serve un\'ora intera: <b>bastano 5 minuti</b> per far partire una nuova serie di giorni di fila.';
        }
        $html = '<p>' . $msg . '</p><p><a href="' . $app . '" style="background:#14213d;color:#fff;padding:12px 18px;border-radius:8px;text-decoration:none">Apri English Sprint</a></p>'
            . '<p style="color:#666;font-size:13px">Non vuoi più il promemoria? <a href="' . $stop . '">Disattivalo qui</a>.</p>';
        if (strpos($r['email'], 'tg:') === 0) {
            require_once __DIR__ . '/../../kindwarelab/bot/lib.php';
            $testo = strip_tags(str_replace('<b>', '', $msg)) . "
" . $app . "
(Per fermarti: /stop)";
            if (kw_bot_collegato('english-sprint', $r['token']) && kw_bot_invia('english-sprint', $r['token'], $subj . "
" . $testo)) $n++;
            continue;
        }
        if (site_send_mail($r['email'], $subj, $html, ['from_name' => 'English Sprint'])) $n++;
    }
    return $n ? "english-sprint: $n promemoria\n" : '';
}
