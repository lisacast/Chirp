<?php
// Chirp Internal > Leads and outreach (admin.php?view=outreach): every outreach lead in one place.
//
// Leads live in chirp-data/leads.sqlite (above public_html). The first time the page opens, it loads
// leads-seed.php (the owner's lists plus DBT centers Claude checked, 2026-12-05) and copies in the
// health plan leads from payers-lib with their stages. Nothing here ever sends email: the owner
// downloads or copies each message and sends it herself, then taps “I sent it”.
declare(strict_types=1);
require_once __DIR__ . '/leads-content.php';

const LEADS_SEED_VERSION = 1;
const LEADS_PER_PAGE = 50;
const LEAD_FIELDS = ['org', 'contact', 'title', 'kind', 'program', 'email', 'phone', 'website', 'form', 'address', 'city', 'state', 'zip', 'country', 'linkedin', 'facebook', 'priority', 'list', 'hook'];

function leadsDb(): PDO
{
    static $db = null;
    if ($db) return $db;
    $file = chirpDataDir() . '/leads.sqlite';
    $db = new PDO('sqlite:' . $file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA journal_mode=WAL');
    $db->exec('CREATE TABLE IF NOT EXISTS leads (id TEXT PRIMARY KEY, org TEXT, contact TEXT, title TEXT, kind TEXT, program TEXT, email TEXT, phone TEXT, website TEXT, form TEXT,
        address TEXT, city TEXT, state TEXT, zip TEXT, country TEXT, linkedin TEXT, facebook TEXT, dbt INTEGER DEFAULT 0, iop INTEGER DEFAULT 0, priority INTEGER DEFAULT 3, list TEXT,
        check_status TEXT, check_note TEXT, hook TEXT, stage TEXT DEFAULT "new", next_step TEXT DEFAULT "", next_date TEXT DEFAULT "", last_contact TEXT DEFAULT "",
        subject TEXT DEFAULT "", body TEXT DEFAULT "", created INTEGER, updated INTEGER)');
    $db->exec('CREATE TABLE IF NOT EXISTS lead_log (n INTEGER PRIMARY KEY AUTOINCREMENT, lead TEXT, d TEXT, text TEXT)');
    $db->exec('CREATE TABLE IF NOT EXISTS lead_meta (k TEXT PRIMARY KEY, v TEXT)');
    $db->exec('CREATE INDEX IF NOT EXISTS leads_stage ON leads(stage, priority)');
    $db->exec('CREATE INDEX IF NOT EXISTS lead_log_lead ON lead_log(lead)');
    @chmod($file, 0600);
    leadsSeed($db);
    return $db;
}

function leadsToday(): string { return (new DateTime('now', new DateTimeZone('America/Los_Angeles')))->format('Y-m-d'); }

function leadsInDays(int $n): string { return (new DateTime('now', new DateTimeZone('America/Los_Angeles')))->modify("+$n days")->format('Y-m-d'); }

/** One-time import of the seed lists and the health plan leads. New seed versions only add leads. */
function leadsSeed(PDO $db): void
{
    $v = (int) ($db->query('SELECT v FROM lead_meta WHERE k="seed"')->fetchColumn() ?: 0);
    if ($v >= LEADS_SEED_VERSION) return;
    $seed = (@include __DIR__ . '/leads-seed.php') ?: [];
    $now = time();
    $db->beginTransaction();
    $ins = $db->prepare('INSERT OR IGNORE INTO leads (id, org, contact, title, kind, program, email, phone, website, form, address, city, state, zip, country, linkedin, facebook, dbt, iop, priority, list, check_status, check_note, hook, stage, created, updated)
        VALUES (:id,:org,:contact,:title,:kind,:program,:email,:phone,:website,:form,:address,:city,:state,:zip,:country,:linkedin,:facebook,:dbt,:iop,:priority,:list,:check,:note,:hook,:stage,:t,:t)');
    foreach ($seed as $l) {
        $row = [];
        foreach (['id', 'org', 'contact', 'title', 'kind', 'program', 'email', 'phone', 'website', 'form', 'address', 'city', 'state', 'zip', 'country', 'linkedin', 'facebook', 'list', 'check', 'note', 'hook', 'stage'] as $k) $row[$k] = (string) ($l[$k] ?? '');
        $row['dbt'] = (int) ($l['dbt'] ?? 0); $row['iop'] = (int) ($l['iop'] ?? 0); $row['priority'] = (int) ($l['priority'] ?? 3); $row['t'] = $now;
        if ($row['stage'] === '') $row['stage'] = 'new';
        $ins->execute($row);
    }
    // Health plan leads (payers-lib), keeping the owner's edits, stage and history.
    if (function_exists('payersAll')) {
        $map = ['draft' => 'new', 'sent' => 'contacted', 'replied' => 'replied', 'meeting' => 'meeting', 'proposal' => 'meeting', 'signed' => 'won', 'notnow' => 'notnow'];
        $log = $db->prepare('INSERT INTO lead_log (lead, d, text) VALUES (?,?,?)');
        foreach (payersAll() as $p) {
            $id = 'hp-' . $p['id'];
            $last = '';
            foreach ($p['log'] as $e) $last = max($last, (string) $e['d']);
            $ins->execute(['id' => $id, 'org' => $p['org'] . ($p['program'] ? ': ' . $p['program'] : ''), 'contact' => $p['name'], 'title' => $p['title'], 'kind' => 'Health plan or payer (' . $p['segment'] . ')',
                'program' => 'plans', 'email' => $p['email'], 'phone' => '', 'website' => '', 'form' => '', 'address' => '', 'city' => '', 'state' => '', 'zip' => '', 'country' => 'USA', 'linkedin' => '', 'facebook' => '',
                'dbt' => 0, 'iop' => 0, 'priority' => 2, 'list' => 'Health plan outreach', 'check' => ['High' => 'verified', 'Medium' => 'unconfirmed', 'Low' => 'unconfirmed'][$p['confidence']] ?? 'unconfirmed',
                'note' => trim($p['check'] . ' ' . $p['why']), 'hook' => '', 'stage' => $map[$p['stage']] ?? 'new', 't' => $now]);
            $db->prepare('UPDATE leads SET subject=?, body=?, next_step=?, next_date=?, last_contact=? WHERE id=? AND body=""')->execute([$p['subject'], $p['body'], $p['next'], $p['next_date'], $p['exported'] ?: $last, $id]);
            foreach ($p['log'] as $e) $log->execute([$id, $e['d'], $e['n']]);
        }
    }
    $db->prepare('INSERT OR REPLACE INTO lead_meta (k, v) VALUES ("seed", ?)')->execute([(string) LEADS_SEED_VERSION]);
    $db->commit();
}

function leadGet(string $id): ?array
{
    $s = leadsDb()->prepare('SELECT * FROM leads WHERE id=?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function leadLog(string $id): array
{
    $s = leadsDb()->prepare('SELECT d, text FROM lead_log WHERE lead=? ORDER BY d DESC, n DESC');
    $s->execute([$id]);
    return $s->fetchAll();
}

function leadNote(string $id, string $text, ?string $day = null): void
{
    leadsDb()->prepare('INSERT INTO lead_log (lead, d, text) VALUES (?,?,?)')->execute([$id, $day ?? leadsToday(), $text]);
}

/** Greeting: “Hi Dr. Miller,” / “Hi Kim,” / “Hi DBT Eastside team,” / “Hi there,”. */
function leadHi(array $l): string
{
    $c = trim((string) $l['contact']);
    if ($c !== '') {
        if (preg_match('/^(Dr\.|Prof\.)\s+(.+)$/', $c, $m)) { $parts = preg_split('/\s+/', $m[2]); return 'Hi ' . $m[1] . ' ' . end($parts) . ','; }
        return 'Hi ' . preg_split('/\s+/', $c)[0] . ',';
    }
    $org = trim(preg_replace('/\s*[\(:].*$/', '', (string) $l['org']));
    return (mb_strlen($org) <= 34 && $org !== '') ? 'Hi ' . $org . ' team,' : 'Hi there,';
}


function leadShortOrg(array $l): string { return trim(preg_replace('/\s*[\(:].*$/', '', (string) $l['org'])) ?: (string) $l['org']; }

/** The message for a lead: her saved edit, or the program template filled in. */
function leadMessage(array $l): array
{
    if (trim((string) $l['body']) !== '') return [(string) $l['subject'], (string) $l['body']];
    $prog = isset(LEAD_TEMPLATES[$l['program']]) ? $l['program'] : 'clinicians';
    [$subject, $body] = LEAD_TEMPLATES[$prog];
    $hook = trim((string) $l['hook']);
    if ($hook === '' && $prog === 'partner' && preg_match('/hospital|medical|health system|clinic\b/i', (string) ($l['kind'] ?? '') . ' ' . $l['org']))
        $hook = 'Patients often leave a hospital stay or appointment with new ways to cope and very little time to practice them before life speeds up again.';
    if ($hook === '') $hook = str_replace(['{in}', '{org}'], [$l['city'] ? ' in ' . $l['city'] : '', leadShortOrg($l)], LEAD_PROGRAMS[$prog][4] ?? '');
    $body = str_replace(['{hi}', '{hook}', '{org}', '{sign}'], [leadHi($l), $hook, leadShortOrg($l), LEAD_SIGN[LEAD_PROGRAMS[$prog][3] ?? 'support'] . "\n\n" . LEAD_FOOTER], $body);
    $body = preg_replace("/ +\n/", "\n", preg_replace('/\. \n/', ".\n", $body));
    return [$subject, $body];
}

/** WHERE clause and params for the list filters. */
function leadsWhere(array $f): array
{
    $w = []; $p = [];
    if (($f['q'] ?? '') !== '') { $w[] = '(org LIKE :q OR contact LIKE :q OR email LIKE :q OR city LIKE :q OR kind LIKE :q)'; $p['q'] = '%' . $f['q'] . '%'; }
    if (($f['stage'] ?? '') === 'active') $w[] = 'stage IN ("contacted","replied","meeting")';
    elseif (isset(LEAD_STAGES[$f['stage'] ?? ''])) { $w[] = 'stage = :stage'; $p['stage'] = $f['stage']; }
    if (isset(LEAD_PROGRAMS[$f['program'] ?? ''])) { $w[] = 'program = :program'; $p['program'] = $f['program']; }
    if (in_array($f['priority'] ?? '', ['1', '2', '3'], true)) { $w[] = 'priority = :pr'; $p['pr'] = (int) $f['priority']; }
    if (($f['state'] ?? '') !== '') { $w[] = 'state = :st'; $p['st'] = $f['state']; }
    if (($f['list'] ?? '') !== '') { $w[] = 'list = :list'; $p['list'] = $f['list']; }
    if (($f['ready'] ?? '') === 'email') $w[] = 'email <> "" AND check_status IN ("verified","fixed")';
    elseif (($f['ready'] ?? '') === 'anyemail') $w[] = 'email <> ""';
    elseif (($f['ready'] ?? '') === 'form') $w[] = 'email = "" AND (form <> "" OR phone <> "")';
    elseif (($f['ready'] ?? '') === 'fix') $w[] = 'check_status IN ("problem","nocontact","unconfirmed")';
    if (!empty($f['dbt'])) $w[] = 'dbt = 1';
    if (!empty($f['due'])) { $w[] = 'next_date <> "" AND next_date <= :today AND stage NOT IN ("won","notnow","dnc")'; $p['today'] = leadsToday(); }
    return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $p];
}

function leadsFilters(): array
{
    $f = [];
    foreach (['q', 'stage', 'program', 'priority', 'state', 'list', 'ready', 'dbt', 'due'] as $k) $f[$k] = mb_substr(trim((string) ($_GET[$k] ?? '')), 0, 80);
    return $f;
}

function leadsQuery(array $f, int $limit = 0, int $offset = 0): array
{
    [$where, $p] = leadsWhere($f);
    $sql = 'SELECT * FROM leads ' . $where . ' ORDER BY CASE WHEN next_date <> "" AND stage NOT IN ("won","notnow","dnc") THEN 0 ELSE 1 END, next_date, priority, CASE check_status WHEN "verified" THEN 0 WHEN "fixed" THEN 0 WHEN "form" THEN 1 WHEN "unconfirmed" THEN 2 WHEN "unchecked" THEN 3 ELSE 4 END, dbt DESC, org';
    if ($limit) $sql .= ' LIMIT ' . $limit . ' OFFSET ' . $offset;
    $s = leadsDb()->prepare($sql);
    $s->execute($p);
    return $s->fetchAll();
}

function leadsCount(array $f): int
{
    [$where, $p] = leadsWhere($f);
    $s = leadsDb()->prepare('SELECT COUNT(*) FROM leads ' . $where);
    $s->execute($p);
    return (int) $s->fetchColumn();
}

// ---------- Actions ----------

/** POST do=lead_*. Returns [notice, redirect query]. */
function leadsPost(): array
{
    $do = (string) ($_POST['do'] ?? '');
    $id = (string) ($_POST['id'] ?? '');
    $t = fn($k, $max = 20000) => mb_substr(trim(str_replace("\r", '', (string) ($_POST[$k] ?? ''))), 0, $max);
    $db = leadsDb();
    $back = (string) ($_POST['back'] ?? '');
    $back = preg_match('/^[a-zA-Z0-9=&%._+\-]*$/', $back) ? $back : '';
    $one = fn() => 'id=' . rawurlencode($id) . ($back !== '' ? '&back=' . rawurlencode($back) : '');

    if ($do === 'lead_add') {
        $org = $t('org', 200);
        if ($org === '') return ['Add the organization or person’s name.', 'tab=add'];
        $email = $t('email', 200);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return ['That email address doesn’t look right.', 'tab=add'];
        $nid = 'my-' . substr(preg_replace('/[^a-z0-9]+/', '-', strtolower($org)), 0, 30) . '-' . bin2hex(random_bytes(2));
        $prog = isset(LEAD_PROGRAMS[$t('program')]) ? $t('program') : 'clinicians';
        $db->prepare('INSERT INTO leads (id, org, contact, title, kind, program, email, phone, website, city, state, country, priority, list, check_status, check_note, hook, stage, created, updated)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,"USA",?,"Added by you","verified",?,?,"new",?,?)')
            ->execute([$nid, $org, $t('contact', 200), $t('title', 200), $t('kind', 100) ?: 'Added by you', $prog, $email, $t('phone', 60), $t('website', 300), $t('city', 100), strtoupper($t('state', 20)), 1, 'You added this lead on ' . leadsToday() . '.', $t('hook', 400), time(), time()]);
        leadNote($nid, 'Added by you.');
        return ['Added ' . $org . '.', 'id=' . rawurlencode($nid)];
    }
    if ($do === 'lead_import') return [leadsImport(), 'tab=add'];
    if ($do === 'lead_bulk') {
        $ids = array_slice(array_map('strval', (array) ($_POST['ids'] ?? [])), 0, 500);
        if (!$ids) return ['Tick at least one lead first.', $back];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stage = $t('stage', 20); $prog = $t('program', 20); $pr = $t('priority', 2);
        $n = 0;
        if (isset(LEAD_STAGES[$stage])) { $s = $db->prepare("UPDATE leads SET stage=?, updated=? WHERE id IN ($in)"); $s->execute(array_merge([$stage, time()], $ids)); $n = $s->rowCount(); foreach ($ids as $i) leadNote($i, 'Stage: ' . LEAD_STAGES[$stage][0]); }
        if (isset(LEAD_PROGRAMS[$prog])) { $s = $db->prepare("UPDATE leads SET program=?, subject=CASE WHEN program=? THEN subject ELSE '' END, body=CASE WHEN program=? THEN body ELSE '' END, updated=? WHERE id IN ($in)"); $s->execute(array_merge([$prog, $prog, $prog, time()], $ids)); $n = max($n, $s->rowCount()); }
        if (in_array($pr, ['1', '2', '3'], true)) { $s = $db->prepare("UPDATE leads SET priority=?, updated=? WHERE id IN ($in)"); $s->execute(array_merge([(int) $pr, time()], $ids)); $n = max($n, $s->rowCount()); }
        return [$n ? "Updated $n lead" . ($n === 1 ? '' : 's') . '.' : 'Choose a stage, program or priority to change.', $back];
    }

    $l = leadGet($id);
    if (!$l) return ['That lead wasn’t found. Refresh the page and try again.', $back];
    $today = leadsToday();
    switch ($do) {
        case 'lead_msg':
            $db->prepare('UPDATE leads SET subject=?, body=?, updated=? WHERE id=?')->execute([$t('subject', 300), $t('body'), time(), $id]);
            return ['Message saved.', $one()];
        case 'lead_msg_reset':
            $db->prepare('UPDATE leads SET subject="", body="", updated=? WHERE id=?')->execute([time(), $id]);
            return ['Back to the standard message for this program.', $one()];
        case 'lead_sent':
            $how = ['email' => 'Sent the email', 'form' => 'Sent a message through their form', 'linkedin' => 'Sent a LinkedIn message', 'call' => 'Called'][$t('how', 20)] ?? 'Reached out';
            $db->prepare('UPDATE leads SET stage=CASE WHEN stage IN ("new","notnow") THEN "contacted" ELSE stage END, last_contact=?, next_step=?, next_date=?, updated=? WHERE id=?')
                ->execute([$today, 'Follow up once if there’s no reply', leadsInDays(7), time(), $id]);
            leadNote($id, $how . '.');
            return ['Marked as contacted. A gentle follow-up is set for a week from today.', $one()];
        case 'lead_stage':
            $stage = $t('stage', 20);
            if (!isset(LEAD_STAGES[$stage])) return ['Pick a stage.', $one()];
            $clear = in_array($stage, ['won', 'notnow', 'dnc'], true);
            $db->prepare('UPDATE leads SET stage=?, next_date=CASE WHEN ? THEN "" ELSE next_date END, next_step=CASE WHEN ? THEN "" ELSE next_step END, last_contact=CASE WHEN ? IN ("replied","meeting","won") THEN ? ELSE last_contact END, updated=? WHERE id=?')
                ->execute([$stage, $clear ? 1 : 0, $clear ? 1 : 0, $stage, $today, time(), $id]);
            leadNote($id, 'Stage: ' . LEAD_STAGES[$stage][0]);
            return ['Moved to ' . LEAD_STAGES[$stage][0] . '.', $one()];
        case 'lead_track':
            $note = $t('note', 4000);
            if ($note !== '') leadNote($id, $note);
            $nd = $t('next_date', 10);
            $db->prepare('UPDATE leads SET next_step=?, next_date=?, last_contact=CASE WHEN ? THEN ? ELSE last_contact END, updated=? WHERE id=?')
                ->execute([$t('next', 400), preg_match('/^\d{4}-\d{2}-\d{2}$/', $nd) ? $nd : '', !empty($_POST['talked']) ? 1 : 0, $today, time(), $id]);
            return ['Saved.', $one()];
        case 'lead_edit':
            $email = $t('email', 200);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return ['That email address doesn’t look right.', $one()];
            $set = []; $vals = [];
            foreach (['org', 'contact', 'title', 'kind', 'phone', 'website', 'form', 'linkedin', 'address', 'city', 'state', 'zip', 'hook'] as $k) { $set[] = "$k=?"; $vals[] = $t($k, 400); }
            $set[] = 'email=?'; $vals[] = $email;
            $prog = $t('program', 20);
            if (isset(LEAD_PROGRAMS[$prog]) && $prog !== $l['program']) { $set[] = 'program=?'; $vals[] = $prog; $set[] = 'subject=""'; $set[] = 'body=""'; }
            $pr = (int) $t('priority', 2); if ($pr >= 1 && $pr <= 3) { $set[] = 'priority=?'; $vals[] = $pr; }
            if ($email !== $l['email'] && $email !== '') { $set[] = 'check_status="verified"'; $set[] = 'check_note=?'; $vals[] = 'You updated the email on ' . $today . '.'; }
            $vals[] = time(); $vals[] = $id;
            $db->prepare('UPDATE leads SET ' . implode(',', $set) . ', updated=? WHERE id=?')->execute($vals);
            return ['Details saved.', $one()];
        case 'lead_partner':
            if (is_file(__DIR__ . '/partners-lib.php')) require_once __DIR__ . '/partners-lib.php';
            if (!function_exists('pipeUpdate')) return ['The Partners pipeline isn’t available.', $one()];
            $msg = pipeUpdate(function (array &$d) use ($l): string {
                $nid = 'p' . date('ymd') . '-' . bin2hex(random_bytes(3));
                $type = str_contains(strtolower($l['kind']), 'clinic') || str_contains(strtolower($l['kind']), 'practice') ? 'clinic' : (str_contains(strtolower($l['kind']), 'health plan') ? 'health' : 'program');
                $d['partners'][$nid] = ['id' => $nid, 'org' => $l['org'], 'city' => trim($l['city'] . ($l['state'] ? ', ' . $l['state'] : ''), ', '), 'type' => $type, 'product' => 'unsure', 'stage' => 'talking',
                    'contact' => $l['contact'], 'title' => $l['title'], 'email' => $l['email'], 'phone' => $l['phone'], 'people' => '', 'staff' => '', 'demo' => '', 'source' => 'From Leads and outreach',
                    'next' => $l['next_step'], 'nextDate' => $l['next_date'], 'steps' => [], 'created' => time(), 'updated' => time(), 'notes' => [['at' => time(), 'text' => 'Moved over from Leads and outreach.']]];
                return 'ok';
            });
            leadNote($id, 'Started partner setup in Partners.');
            $db->prepare('UPDATE leads SET stage="meeting", updated=? WHERE id=? AND stage IN ("new","contacted","replied")')->execute([time(), $id]);
            return ['Added to the Partners pipeline as “Talking”. Setup steps and billing are tracked there.', $one()];
        case 'lead_delete':
            if (!str_starts_with($id, 'my-') && !str_starts_with($id, 'imp-')) return ['Only leads you added can be deleted. Use “Not now” or “Do not contact” for the others.', $one()];
            $db->prepare('DELETE FROM leads WHERE id=?')->execute([$id]);
            $db->prepare('DELETE FROM lead_log WHERE lead=?')->execute([$id]);
            return ['Deleted.', $back];
    }
    return ['Unknown action.', $back];
}

/** Import a .csv or .xlsx (first sheet). Columns are matched by their headings. */
function leadsImport(): string
{
    $f = $_FILES['file'] ?? null;
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) return 'Choose a .csv or .xlsx file first.';
    if ($f['size'] > 8 * 1024 * 1024) return 'That file is over 8 MB. Split it into smaller files.';
    $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
    $rows = $ext === 'xlsx' ? leadsReadXlsx((string) $f['tmp_name']) : ($ext === 'csv' ? leadsReadCsv((string) $f['tmp_name']) : null);
    if ($rows === null) return 'Use a .csv or .xlsx file.';
    if (count($rows) < 2) return 'That file looks empty.';
    $alias = ['org' => ['organization', 'organization (or individual)', 'org', 'company', 'name', 'hospital name', 'practice', 'agency', 'clinic'], 'first' => ['first name', 'contact fname', 'first'], 'last' => ['last name', 'contact lname', 'last'],
        'contact' => ['contact', 'contact name', 'person'], 'title' => ['title', 'contact title', 'role'], 'email' => ['email', 'email address', 'e-mail'], 'phone' => ['phone', 'phone number', 'telephone'],
        'website' => ['website', 'web', 'url', 'site'], 'address' => ['address', 'address 1', 'street'], 'city' => ['city', 'town'], 'state' => ['state', 'province'], 'zip' => ['zip', 'zip code', 'zip/postal code', 'postal code'],
        'country' => ['country'], 'notes' => ['notes', 'note'], 'dbt' => ['dbt'], 'iop' => ['iop', 'iop (intensive outpatient program)']];
    $head = array_map(fn($h) => strtolower(trim((string) $h)), $rows[0]);
    $col = [];
    foreach ($alias as $k => $names) foreach ($head as $i => $h) if (!isset($col[$k]) && (in_array($h, $names, true) || str_ends_with($h, ' name') && $k === 'org' && $i === 0)) $col[$k] = $i;
    if (!isset($col['org'])) return 'The first row needs a heading like “Organization” or “Name”.';
    $listName = 'Imported ' . leadsToday() . ': ' . mb_substr(pathinfo((string) $f['name'], PATHINFO_FILENAME), 0, 40);
    $prog = isset(LEAD_PROGRAMS[$_POST['program'] ?? '']) ? (string) $_POST['program'] : 'clinicians';
    $db = leadsDb();
    $exists = $db->prepare('SELECT 1 FROM leads WHERE (email <> "" AND lower(email)=lower(?)) OR (lower(org)=lower(?) AND city=?) LIMIT 1');
    $ins = $db->prepare('INSERT INTO leads (id, org, contact, title, kind, program, email, phone, website, address, city, state, zip, country, dbt, iop, priority, list, check_status, check_note, stage, created, updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,"new",?,?)');
    $added = 0; $dupes = 0; $bad = 0;
    $db->beginTransaction();
    foreach (array_slice($rows, 1) as $r) {
        $g = fn($k) => isset($col[$k]) ? trim(preg_replace('/\s+/', ' ', (string) ($r[$col[$k]] ?? ''))) : '';
        $org = $g('org');
        if ($org === '') continue;
        $email = $g('email');
        $note = 'Imported from your file; not checked against their website yet.';
        $broken = $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL);
        if ($broken) { $note .= ' “' . $email . '” isn’t a valid email address.'; $email = ''; }
        $exists->execute([$email, $org, $g('city')]);
        if ($exists->fetchColumn()) { $dupes++; continue; }
        if ($broken) $bad++;
        $contact = $g('contact') ?: trim($g('first') . ' ' . $g('last'));
        $ins->execute(['imp-' . substr(preg_replace('/[^a-z0-9]+/', '-', strtolower($org)), 0, 30) . '-' . bin2hex(random_bytes(3)), $org, $contact, $g('title'), 'Imported', $prog, $email, $g('phone'), $g('website'), $g('address'), $g('city'), $g('state'), $g('zip'), $g('country') ?: 'USA',
            $g('dbt') !== '' ? 1 : 0, $g('iop') !== '' ? 1 : 0, 2, $listName, $email === '' ? 'problem' : 'unchecked', $note . ($g('notes') !== '' ? ' Your note: ' . $g('notes') : ''), time(), time()]);
        $added++;
    }
    $db->commit();
    return "Imported $added lead" . ($added === 1 ? '' : 's') . ($dupes ? ", skipped $dupes already in your list" : '') . ($bad ? ", $bad with a broken email (flagged)" : '') . '. They’re in the list “' . $listName . '”.';
}

function leadsReadCsv(string $path): array
{
    $out = [];
    $h = fopen($path, 'r');
    $first = fgets($h); rewind($h);
    $sep = substr_count((string) $first, "\t") > substr_count((string) $first, ',') ? "\t" : ',';
    while (($r = fgetcsv($h, 0, $sep, '"', '')) !== false) $out[] = array_map(fn($v) => preg_replace('/^\xEF\xBB\xBF/', '', (string) $v), $r);
    fclose($h);
    return $out;
}

function leadsReadXlsx(string $path): array
{
    if (!class_exists('ZipArchive')) return [];
    $z = new ZipArchive();
    if ($z->open($path) !== true) return [];
    $strings = [];
    if (($ss = $z->getFromName('xl/sharedStrings.xml')) !== false) {
        $x = @simplexml_load_string($ss);
        if ($x) foreach ($x->si as $si) $strings[] = isset($si->t) ? (string) $si->t : implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]') ?: []));
    }
    $sheet = $z->getFromName('xl/worksheets/sheet1.xml');
    $z->close();
    $x = $sheet ? @simplexml_load_string($sheet) : null;
    if (!$x) return [];
    $rows = [];
    foreach ($x->sheetData->row as $row) {
        $r = [];
        foreach ($row->c as $c) {
            preg_match('/^([A-Z]+)/', (string) $c['r'], $m);
            $i = 0; foreach (str_split($m[1] ?? 'A') as $ch) $i = $i * 26 + ord($ch) - 64; $i--;
            $t = (string) $c['t'];
            $v = $t === 's' ? ($strings[(int) $c->v] ?? '') : ($t === 'inlineStr' ? (string) $c->is->t : (string) $c->v);
            if ($t !== 's' && $t !== 'inlineStr' && preg_match('/^\d+\.0+$/', $v)) $v = (string) (int) $v;
            $r[$i] = $v;
        }
        if ($r) { $max = max(array_keys($r)); $full = array_fill(0, $max + 1, ''); foreach ($r as $i => $v) $full[$i] = $v; $rows[] = $full; }
    }
    return $rows;
}

// ---------- Downloads ----------

/** Selected leads' messages as .eml drafts (zip if more than one). Marks nothing as sent. */
function leadsEml(array $ids): string
{
    $ids = array_slice(array_map('strval', $ids), 0, 200);
    $pick = [];
    foreach ($ids as $id) { $l = leadGet($id); if ($l && $l['email'] !== '' && $l['stage'] !== 'dnc') $pick[] = $l; }
    if (!$pick) return 'None of the ticked leads has an email address. Use their contact form or phone instead.';
    if (count($pick) > 1 && !class_exists('ZipArchive')) return 'Your server can’t make zip files, so download one draft at a time.';
    $eml = function (array $l): string { [$s, $b] = leadMessage($l); return payersEml(['email' => $l['email'], 'name' => $l['contact'], 'subject' => $s, 'body' => $b]); };
    $name = fn($l) => 'chirp-' . trim(substr(preg_replace('/[^a-z0-9]+/', '-', strtolower($l['org'])), 0, 50), '-') . '.eml';
    header('Cache-Control: no-store');
    if (count($pick) === 1) {
        header('Content-Type: message/rfc822');
        header('Content-Disposition: attachment; filename="' . $name($pick[0]) . '"');
        echo $eml($pick[0]);
        exit;
    }
    $tmp = tempnam(sys_get_temp_dir(), 'eml');
    $z = new ZipArchive();
    $z->open($tmp, ZipArchive::OVERWRITE);
    foreach ($pick as $l) $z->addFromString($name($l), $eml($l));
    $z->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="chirp-email-drafts-' . leadsToday() . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}

/** The filtered list as a real Excel file (.xlsx), built without extra libraries. */
function leadsXlsx(array $f): never
{
    $rows = leadsQuery($f);
    $head = ['Organization', 'Contact', 'Title', 'Type', 'Program', 'Priority', 'Stage', 'Next step', 'Next date', 'Last contact', 'Email', 'Phone', 'Contact form', 'Website', 'LinkedIn', 'Address', 'City', 'State', 'Zip', 'Country', 'DBT', 'IOP', 'Contact check', 'Check note', 'List', 'Subject', 'Message', 'History'];
    $logs = [];
    foreach (leadsDb()->query('SELECT lead, d, text FROM lead_log ORDER BY d, n') as $e) $logs[$e['lead']][] = $e['d'] . ': ' . $e['text'];
    $data = [$head];
    foreach ($rows as $l) {
        [$s, $b] = leadMessage($l);
        $data[] = [$l['org'], $l['contact'], $l['title'], $l['kind'], LEAD_PROGRAMS[$l['program']][1] ?? $l['program'], ['1' => 'High', '2' => 'Medium', '3' => 'Low'][(string) $l['priority']] ?? '', LEAD_STAGES[$l['stage']][0] ?? $l['stage'], $l['next_step'], $l['next_date'], $l['last_contact'],
            $l['email'], $l['phone'], $l['form'], $l['website'], $l['linkedin'], $l['address'], $l['city'], $l['state'], $l['zip'], $l['country'], $l['dbt'] ? 'Yes' : '', $l['iop'] ? 'Yes' : '',
            LEAD_CHECKS[$l['check_status']][0] ?? '', $l['check_note'], $l['list'], $s, $b, implode("\n", $logs[$l['id']] ?? [])];
    }
    $widths = [38, 22, 22, 26, 20, 9, 14, 28, 11, 12, 32, 16, 30, 30, 30, 30, 16, 7, 8, 9, 6, 6, 18, 60, 26, 36, 60, 50];
    $col = function (int $i): string { $s = ''; $i++; while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m) . $s; $i = intdiv($i - 1, 26); } return $s; };
    $x = fn($v) => htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
    foreach ($widths as $i => $w) $sheet .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
    $sheet .= '</cols><sheetData>';
    foreach ($data as $ri => $r) {
        $sheet .= '<row r="' . ($ri + 1) . '">';
        foreach ($r as $ci => $v) if ((string) $v !== '') $sheet .= '<c r="' . $col($ci) . ($ri + 1) . '" t="inlineStr"' . ($ri === 0 ? ' s="1"' : '') . '><is><t xml:space="preserve">' . $x($v) . '</t></is></c>';
        $sheet .= '</row>';
    }
    $sheet .= '</sheetData><autoFilter ref="A1:' . $col(count($head) - 1) . max(1, count($data)) . '"/></worksheet>';
    $tmp = tempnam(sys_get_temp_dir(), 'xl');
    $z = new ZipArchive();
    $z->open($tmp, ZipArchive::OVERWRITE);
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Leads" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">Leads!$A$1:$' . $col(count($head) - 1) . '$' . max(1, count($data)) . '</definedName></definedNames></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFFF1C2"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf/><xf fontId="1" fillId="2" applyFont="1" applyFill="1"/></cellXfs></styleSheet>');
    $z->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $z->close();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="chirp-leads-' . leadsToday() . '.xlsx"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

// ---------- Screens ----------

function leadsUrl(array $f, array $over = []): string
{
    $q = array_filter(array_merge($f, $over), fn($v) => $v !== '' && $v !== null);
    return '/admin?view=outreach' . ($q ? '&' . http_build_query($q) : '');
}

function leadsBadge(string $label, string $bg, string $title = ''): string
{
    return '<span class="lbadge" style="background:' . $bg . '"' . ($title !== '' ? ' title="' . hubH($title) . '"' : '') . '>' . hubH($label) . '</span>';
}

function leadsView(string $notice, string $csrf): string
{
    $tab = (string) ($_GET['tab'] ?? '');
    if (($_GET['id'] ?? '') !== '') return leadsOne((string) $_GET['id'], $notice, $csrf);
    $hid = fn($do) => '<input type="hidden" name="csrf" value="' . hubH($csrf) . '"><input type="hidden" name="do" value="' . $do . '">';
    $f = leadsFilters();
    $o = hubIntro('Leads and outreach', 'Every person and organization you might reach out to, in one place. Pick a lead, send the ready message from your own email, then tap “I sent it”. Nothing here sends email for you.',
        '<a class="btn ghost sm" href="' . hubH(leadsUrl($f, ['xlsx' => 1])) . '">⬇ Download this list (.xlsx)</a>');
    if ($notice !== '') $o .= '<p class="pnote">' . hubH($notice) . '</p>';
    $tabs = ['' => 'Leads', 'programs' => 'Programs and messages', 'add' => 'Add or import', 'how' => 'How it works'];
    $o .= '<nav class="ptabs">';
    foreach ($tabs as $k => $lab) $o .= '<a class="' . ($k === $tab ? 'on' : '') . '" href="/admin?view=outreach' . ($k ? '&amp;tab=' . $k : '') . '">' . $lab . '</a>';
    $o .= '</nav>';
    if ($tab === 'programs') return $o . leadsProgramsTab();
    if ($tab === 'add') return $o . leadsAddTab($hid);
    if ($tab === 'how') return $o . leadsHowTab();

    $db = leadsDb();
    // Stage strip with counts (the whole list, not the filter)
    $counts = []; foreach ($db->query('SELECT stage, COUNT(*) n FROM leads GROUP BY stage') as $r) $counts[$r['stage']] = (int) $r['n'];
    $due = leadsCount(['due' => 1]);
    $o .= '<div class="lstages">';
    $o .= '<a class="' . ($f['stage'] === '' && !$f['due'] ? 'on' : '') . '" href="' . hubH(leadsUrl(array_merge($f, ['stage' => '', 'due' => '']))) . '"><b>' . number_format(array_sum($counts)) . '</b>All leads</a>';
    if ($due) $o .= '<a class="due' . ($f['due'] ? ' on' : '') . '" href="' . hubH(leadsUrl(['due' => 1])) . '"><b>' . $due . '</b>Follow-ups due</a>';
    foreach (LEAD_STAGES as $k => [$lab, $bg]) $o .= '<a class="' . ($f['stage'] === $k ? 'on' : '') . '" style="--bg:' . $bg . '" href="' . hubH(leadsUrl(array_merge($f, ['stage' => $k, 'due' => '']))) . '"><b>' . number_format($counts[$k] ?? 0) . '</b>' . hubH($lab) . '</a>';
    $o .= '</div>';

    // Filters
    $sel = function (string $name, array $opts, string $cur, string $all): string {
        $s = '<select class="field" name="' . $name . '" aria-label="' . hubH($all) . '"><option value="">' . hubH($all) . '</option>';
        foreach ($opts as $v => $l) $s .= '<option value="' . hubH((string) $v) . '"' . ((string) $v === $cur ? ' selected' : '') . '>' . hubH($l) . '</option>';
        return $s . '</select>';
    };
    $states = []; foreach ($db->query('SELECT state, COUNT(*) n FROM leads WHERE state <> "" GROUP BY state ORDER BY state') as $r) $states[$r['state']] = $r['state'] . ' (' . $r['n'] . ')';
    $lists = []; foreach ($db->query('SELECT list, COUNT(*) n FROM leads GROUP BY list ORDER BY n') as $r) $lists[$r['list']] = $r['list'] . ' (' . number_format((int) $r['n']) . ')';
    $progs = []; foreach (LEAD_PROGRAMS as $k => $p) $progs[$k] = $p[1];
    $o .= '<form class="lfilter" method="get"><input type="hidden" name="view" value="outreach">' . ($f['stage'] !== '' ? '<input type="hidden" name="stage" value="' . hubH($f['stage']) . '">' : '')
        . '<input class="field" type="search" name="q" value="' . hubH($f['q']) . '" placeholder="Search name, email, city or type">'
        . $sel('program', $progs, $f['program'], 'Any program')
        . $sel('priority', ['1' => 'High priority', '2' => 'Medium priority', '3' => 'Low priority'], $f['priority'], 'Any priority')
        . $sel('ready', ['email' => 'Checked email', 'anyemail' => 'Has an email', 'form' => 'Form or phone only', 'fix' => 'Needs a contact fixed'], $f['ready'], 'Any contact')
        . $sel('state', $states, $f['state'], 'Any state')
        . $sel('list', $lists, $f['list'], 'Any list')
        . '<label class="lchk"><input type="checkbox" name="dbt" value="1"' . ($f['dbt'] ? ' checked' : '') . '> DBT only</label>'
        . '<button class="btn sm">Show</button>' . (array_filter($f) ? '<a class="btn ghost sm" href="/admin?view=outreach">Clear</a>' : '') . '</form>';

    $total = leadsCount($f);
    $page = max(1, (int) ($_GET['p'] ?? 1));
    $pages = max(1, (int) ceil($total / LEADS_PER_PAGE));
    $page = min($page, $pages);
    $rows = leadsQuery($f, LEADS_PER_PAGE, ($page - 1) * LEADS_PER_PAGE);
    $back = ltrim(substr(leadsUrl($f, ['p' => $page > 1 ? $page : '']), strlen('/admin?view=outreach')), '&');

    $o .= '<form method="post" id="lbulk" class="lbulk">' . $hid('lead_bulk') . '<input type="hidden" name="back" value="' . hubH($back) . '">'
        . '<label class="lchk"><input type="checkbox" data-lall> <span data-lcount>Select</span></label>'
        . '<select class="field" name="stage" aria-label="Set stage"><option value="">Set stage…</option>';
    foreach (LEAD_STAGES as $k => [$lab]) $o .= '<option value="' . $k . '">' . hubH($lab) . '</option>';
    $o .= '</select><select class="field" name="program" aria-label="Set program"><option value="">Set program…</option>';
    foreach ($progs as $k => $lab) $o .= '<option value="' . $k . '">' . hubH($lab) . '</option>';
    $o .= '</select><select class="field" name="priority" aria-label="Set priority"><option value="">Set priority…</option><option value="1">High</option><option value="2">Medium</option><option value="3">Low</option></select>'
        . '<button class="btn sm ghost">Apply</button><button class="btn sm" name="do" value="lead_eml" formnovalidate>⬇ Email drafts for ticked</button></form>';

    $o .= '<p class="sub lsum">' . number_format($total) . ' lead' . ($total === 1 ? '' : 's') . ($pages > 1 ? ' · page ' . $page . ' of ' . $pages : '') . '. Follow-ups that are due come first, then high priority.</p>';
    if (!$rows) return $o . '<div class="card"><p>No leads match. Try clearing a filter.</p></div>' . leadsScript();
    $o .= '<div class="ltable" role="table">';
    foreach ($rows as $l) {
        [$sl, $sbg] = LEAD_STAGES[$l['stage']] ?? ['?', '#eee'];
        [$cl, $cbg, $ct] = LEAD_CHECKS[$l['check_status']] ?? ['', '#eee', ''];
        $isDue = $l['next_date'] !== '' && $l['next_date'] <= leadsToday() && !in_array($l['stage'], ['won', 'notnow', 'dnc'], true);
        $where = trim($l['city'] . ($l['state'] ? ', ' . $l['state'] : ''), ', ');
        $o .= '<div class="lrow' . ($isDue ? ' isdue' : '') . '" role="row"><input type="checkbox" name="ids[]" value="' . hubH($l['id']) . '" form="lbulk" data-lpick aria-label="Select ' . hubH($l['org']) . '">'
            . '<a class="lmain" href="/admin?view=outreach&amp;id=' . rawurlencode($l['id']) . '&amp;back=' . rawurlencode($back) . '"><b>' . hubH($l['org']) . '</b>'
            . '<small>' . hubH(implode(' · ', array_filter([$l['contact'], $l['kind'], $where]))) . '</small></a>'
            . '<span class="lmeta">' . leadsBadge(LEAD_PROGRAMS[$l['program']][1] ?? $l['program'], '#f1eaff') . ($l['dbt'] ? leadsBadge('DBT', '#e6f7ee') : '') . ($l['priority'] == 1 ? leadsBadge('High', '#ffe6c7') : '') . '</span>'
            . '<span class="lmeta">' . leadsBadge($cl, $cbg, $ct) . '</span>'
            . '<span class="lnext">' . leadsBadge($sl, $sbg) . ($l['next_date'] !== '' ? '<small' . ($isDue ? ' class="due"' : '') . '>' . hubH($l['next_step'] ?: 'Next step') . ' · ' . hubH($l['next_date']) . '</small>' : ($l['last_contact'] ? '<small>Last contact ' . hubH($l['last_contact']) . '</small>' : '')) . '</span></div>';
    }
    $o .= '</div>';
    if ($pages > 1) {
        $o .= '<nav class="lpages">';
        if ($page > 1) $o .= '<a class="btn ghost sm" href="' . hubH(leadsUrl($f, ['p' => $page - 1])) . '">← Previous</a>';
        $o .= '<span>Page ' . $page . ' of ' . $pages . '</span>';
        if ($page < $pages) $o .= '<a class="btn ghost sm" href="' . hubH(leadsUrl($f, ['p' => $page + 1])) . '">Next →</a>';
        $o .= '</nav>';
    }
    return $o . leadsScript();
}

function leadsOne(string $id, string $notice, string $csrf): string
{
    $l = leadGet($id);
    $back = (string) ($_GET['back'] ?? '');
    $back = preg_match('/^[a-zA-Z0-9=&%._+\-]*$/', $back) ? $back : '';
    $backUrl = '/admin?view=outreach' . ($back !== '' ? '&' . $back : '');
    if (!$l) return hubIntro('Lead not found', '<a href="' . hubH($backUrl) . '">Back to all leads</a>');
    $hid = fn($do) => '<input type="hidden" name="csrf" value="' . hubH($csrf) . '"><input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . hubH($l['id']) . '"><input type="hidden" name="back" value="' . hubH($back) . '">';
    [$subject, $body] = leadMessage($l);
    [$cl, $cbg, $ct] = LEAD_CHECKS[$l['check_status']] ?? ['', '#eee', ''];
    $prog = LEAD_PROGRAMS[$l['program']] ?? LEAD_PROGRAMS['clinicians'];
    $where = trim(implode(', ', array_filter([$l['address'], $l['city'], trim($l['state'] . ' ' . $l['zip'])])), ', ');

    $o = '<p class="lback"><a href="' . hubH($backUrl) . '">← All leads</a></p>';
    $o .= '<div class="intro"><div><h1>' . hubH($l['org']) . '</h1><p class="sub">' . hubH(implode(' · ', array_filter([$l['kind'], $where, $l['list']]))) . '</p></div>'
        . '<form method="post" class="lstagepick">' . $hid('lead_stage') . '<label class="sub">Stage</label><select class="field" name="stage" data-autosubmit>';
    foreach (LEAD_STAGES as $k => [$lab]) $o .= '<option value="' . $k . '"' . ($k === $l['stage'] ? ' selected' : '') . '>' . hubH($lab) . '</option>';
    $o .= '</select><noscript><button class="btn sm">Save</button></noscript></form></div>';
    if ($notice !== '') $o .= '<p class="pnote">' . hubH($notice) . '</p>';
    if ($l['stage'] === 'dnc') $o .= '<p class="err">Marked “Do not contact”. Please don’t reach out again.</p>';

    // Who and how to reach
    $reach = '';
    if ($l['email'] !== '') $reach .= '<a class="btn sm" href="' . hubH(payersGmailUrl(['email' => $l['email'], 'subject' => $subject, 'body' => $body])) . '" target="_blank" rel="noopener">Open in Gmail ↗</a>'
        . '<form method="post">' . $hid('lead_eml') . '<input type="hidden" name="ids[]" value="' . hubH($l['id']) . '"><button class="btn sm ghost">⬇ Email draft (.eml)</button></form>';
    if ($l['form'] !== '') $reach .= '<a class="btn sm ghost" href="' . hubH($l['form']) . '" target="_blank" rel="noopener">Their contact form ↗</a>';
    if ($l['linkedin'] !== '') $reach .= '<a class="btn sm ghost" href="' . hubH($l['linkedin']) . '" target="_blank" rel="noopener">LinkedIn ↗</a>';
    if ($l['website'] !== '') $reach .= '<a class="btn sm ghost" href="' . hubH($l['website']) . '" target="_blank" rel="noopener">Website ↗</a>';

    $o .= '<div class="lone"><section class="card"><div class="top"><div><span class="k">Ready message</span><h2>' . hubH($prog[0]) . '</h2></div>' . leadsBadge($cl, $cbg, $ct) . '</div>'
        . '<p class="lcheck"><b>Contact check:</b> ' . hubH($ct) . ($l['check_note'] !== '' ? ' ' . hubH($l['check_note']) : '') . '</p>'
        . '<div class="lto"><span><b>To:</b> ' . hubH(trim($l['contact'] . ($l['email'] ? ' <' . $l['email'] . '>' : ''))) . ($l['email'] === '' ? ' <i>no email: use the form, phone or LinkedIn</i>' : '') . '</span>' . ($l['phone'] ? '<span><b>Phone:</b> <a href="tel:' . hubH(preg_replace('/[^0-9+]/', '', $l['phone'])) . '">' . hubH($l['phone']) . '</a></span>' : '') . '</div>'
        . '<form method="post" class="pform">' . $hid('lead_msg') . '<label>Subject<input class="field" name="subject" value="' . hubH($subject) . '"></label>'
        . '<label>Message <span class="sub">(edit freely, then Save)</span><textarea class="field" name="body" rows="13" id="lbody">' . hubH($body) . '</textarea></label>'
        . '<div class="row"><button class="btn sm ghost">Save changes</button><button type="button" class="btn sm ghost" data-copy="lbody-copy">Copy message</button>'
        . (trim((string) $l['body']) !== '' ? '<button class="btn sm ghost" name="do" value="lead_msg_reset">Use the standard message</button>' : '') . '</div></form>'
        . '<pre id="lbody-copy" hidden>' . hubH($body) . '</pre>'
        . '<div class="row lreach">' . $reach . '</div>'
        . '<form method="post" class="lsent">' . $hid('lead_sent') . '<span>Sent it?</span><select class="field" name="how"><option value="email">By email</option><option value="form"' . ($l['email'] === '' ? ' selected' : '') . '>Through their form</option><option value="linkedin">On LinkedIn</option><option value="call">By phone</option></select><button class="btn">✓ I sent it</button></form>'
        . '<p class="sub">“I sent it” moves the lead to Contacted, records today as the last contact, and sets one gentle follow-up for a week from now.</p></section>';

    // Right column: tracking, details, history
    $log = leadLog($l['id']);
    $o .= '<aside class="lside"><section class="card"><span class="k">Next step</span>'
        . '<p class="lnow">' . ($l['next_step'] !== '' || $l['next_date'] !== '' ? '<b>' . hubH($l['next_step'] ?: 'Follow up') . '</b>' . ($l['next_date'] ? ' · ' . hubH($l['next_date']) : '') : 'None set') . '<br><span class="sub">Last contact: ' . hubH($l['last_contact'] ?: 'not yet') . '</span></p>'
        . '<form method="post" class="pform">' . $hid('lead_track') . '<label>What happened <span class="sub">(saved to the history)</span><textarea class="field" name="note" rows="3" placeholder="e.g. Program director replied, wants a call next week"></textarea></label>'
        . '<label class="lchk"><input type="checkbox" name="talked" value="1"> We were in touch today</label>'
        . '<div class="p2"><label>Next step<input class="field" name="next" value="' . hubH($l['next_step']) . '"></label><label>By<input class="field" type="date" name="next_date" value="' . hubH($l['next_date']) . '"></label></div>'
        . '<button class="btn sm">Save</button></form>'
        . (in_array($l['program'], ['partner', 'plans', 'work', 'families', 'frontline', 'campus', 'education'], true) && in_array($l['stage'], ['replied', 'meeting', 'won'], true)
            ? '<form method="post">' . $hid('lead_partner') . '<button class="btn sm ghost">Start partner setup in Partners →</button></form>' : '')
        . '</section>';
    $o .= '<section class="card"><span class="k">History</span>' . ($log ? '<ul class="plog">' . implode('', array_map(fn($e) => '<li><time>' . hubH($e['d']) . '</time> ' . hubH($e['text']) . '</li>', $log)) . '</ul>' : '<p class="sub">Nothing yet.</p>') . '</section>';
    $o .= '<section class="card"><details><summary>Edit details</summary><form method="post" class="pform">' . $hid('lead_edit');
    foreach (['org' => 'Organization', 'contact' => 'Contact name', 'title' => 'Their title', 'email' => 'Email', 'phone' => 'Phone', 'website' => 'Website', 'form' => 'Contact form link', 'linkedin' => 'LinkedIn', 'kind' => 'Type', 'address' => 'Address', 'city' => 'City', 'state' => 'State', 'zip' => 'Zip'] as $k => $lab)
        $o .= '<label>' . $lab . '<input class="field" name="' . $k . '" value="' . hubH((string) $l[$k]) . '"></label>';
    $o .= '<label>Program<select class="field" name="program">';
    foreach (LEAD_PROGRAMS as $k => $p) $o .= '<option value="' . $k . '"' . ($k === $l['program'] ? ' selected' : '') . '>' . hubH($p[0]) . '</option>';
    $o .= '</select></label><label>Priority<select class="field" name="priority">';
    foreach (['1' => 'High', '2' => 'Medium', '3' => 'Low'] as $k => $lab) $o .= '<option value="' . $k . '"' . ((string) $l['priority'] === $k ? ' selected' : '') . '>' . $lab . '</option>';
    $o .= '</select></label><label>Personal first line <span class="sub">(goes after “I’m Lisa…”)</span><textarea class="field" name="hook" rows="2">' . hubH((string) $l['hook']) . '</textarea></label>'
        . '<p class="sub">Changing the program starts a fresh message for the new program.</p><button class="btn sm">Save details</button></form>'
        . ((str_starts_with($l['id'], 'my-') || str_starts_with($l['id'], 'imp-')) ? '<form method="post">' . $hid('lead_delete') . '<button class="btn sm ghost">Delete this lead</button></form>' : '')
        . '</details></section></aside></div>';
    return $o . leadsScript();
}

function leadsProgramsTab(): string
{
    $copy = (@include __DIR__ . '/leads-programs.php') ?: [];
    $db = leadsDb();
    $n = []; foreach ($db->query('SELECT program, COUNT(*) c FROM leads GROUP BY program') as $r) $n[$r['program']] = (int) $r['c'];
    $o = '<p class="sub" style="margin-bottom:14px">What each program offers, who it’s for, and words ready to copy for emails, LinkedIn and newsletters. Every lead is matched to one of these, and its ready message comes from here.</p><div class="lprogs">';
    $colors = ['clinicians' => '#7b3ff2', 'expert' => '#6a2fe0', 'partner' => '#1f6feb', 'plans' => '#0f7a47', 'work' => '#b45309', 'families' => '#c2571a', 'education' => '#2563eb', 'frontline' => '#c8414f', 'campus' => '#15803d', 'awareness' => '#625f6e'];
    foreach (LEAD_PROGRAMS as $k => [$label, $short, $page]) {
        $c = $copy[$k] ?? ['who' => '', 'pieces' => []];
        [$s, $b] = leadMessage(['program' => $k, 'contact' => '', 'org' => '', 'city' => '', 'hook' => '', 'body' => '', 'subject' => '']);
        $o .= '<details class="card lprog" style="border-top:6px solid ' . ($colors[$k] ?? '#7b3ff2') . '"><summary><span><b>' . hubH($label) . '</b><small>' . number_format($n[$k] ?? 0) . ' leads · <a href="https://' . hubH($page) . '" target="_blank" rel="noopener">' . hubH($page) . ' ↗</a></small></span></summary>'
            . ($c['who'] ? '<p><b>Who to reach:</b> ' . hubH($c['who']) . '</p>' : '')
            . '<h3>Standard email for leads</h3><p class="sub">Subject: ' . hubH($s) . '</p>' . hubCopy($b, 'Copy email')
            . ($k === 'plans' ? '<p><a href="/admin?view=payers&amp;tab=guide">Pricing and talking points for health plans →</a></p>' : '');
        foreach ($c['pieces'] as $pc) $o .= '<h3>' . hubH($pc['title']) . '</h3>' . hubCopy($pc['text'], 'Copy');
        $o .= '</details>';
    }
    $o .= '</div><div class="card" style="margin-top:16px"><h2>Decks and printables</h2><p>Program decks (PowerPoint and PDF), the Clinician Program deck and the partner onboarding guide are in your Chirp project files under chirp-programs, chirp-pro/clinician-program and chirp-pro-plus/partner-docs. Attach a PDF only after someone asks for more; first emails work best with just a link.</p></div>';
    return $o;
}

function leadsAddTab(callable $hid): string
{
    $o = '<div class="cols"><form method="post" class="card pform">' . $hid('lead_add') . '<h2>Add one lead</h2>'
        . '<div class="p2"><label>Organization or person<input class="field" name="org" required></label><label>Type<input class="field" name="kind" placeholder="e.g. DBT clinic, school, hospital"></label></div>'
        . '<div class="p2"><label>Contact name<input class="field" name="contact"></label><label>Their title<input class="field" name="title"></label></div>'
        . '<div class="p2"><label>Email<input class="field" type="email" name="email"></label><label>Phone<input class="field" name="phone"></label></div>'
        . '<div class="p2"><label>City<input class="field" name="city"></label><label>State<input class="field" name="state" maxlength="20"></label></div>'
        . '<label>Website<input class="field" name="website"></label><label>Program<select class="field" name="program">';
    foreach (LEAD_PROGRAMS as $k => $p) $o .= '<option value="' . $k . '">' . hubH($p[0]) . '</option>';
    $o .= '</select></label><label>Personal first line <span class="sub">(optional, e.g. how you met)</span><textarea class="field" name="hook" rows="2"></textarea></label><button class="btn">Add lead</button></form>';
    $o .= '<form method="post" enctype="multipart/form-data" class="card pform">' . $hid('lead_import') . '<h2>Import a list</h2><p class="sub">An Excel (.xlsx) or .csv file. The first row should be headings such as Organization, First Name, Last Name, Email, Phone, City, State. Only the first sheet is read. Leads already in your list are skipped, and broken emails are flagged.</p>'
        . '<label>File<input class="field" type="file" name="file" accept=".xlsx,.csv" required></label><label>Program for these leads<select class="field" name="program">';
    foreach (LEAD_PROGRAMS as $k => $p) $o .= '<option value="' . $k . '">' . hubH($p[0]) . '</option>';
    return $o . '</select></label><button class="btn">Import</button></form></div>';
}

function leadsHowTab(): string
{
    return '<div class="cards">'
        . '<div class="card tone-yellow"><span class="k">Each day</span><h3>Start with what’s due</h3><p>Open “Follow-ups due” first, then work through high priority leads with a checked email. Ten to twenty personal messages a day is plenty, and keeps your email in good standing.</p></div>'
        . '<div class="card tone-lilac"><span class="k">Sending</span><h3>You always send it</h3><p>Open a lead, glance at the contact check, tidy the message, then use Open in Gmail, the .eml draft (Outlook or Apple Mail), their contact form or LinkedIn. Tap “I sent it” and a follow-up is set for a week later.</p></div>'
        . '<div class="card tone-mint"><span class="k">Stages</span><h3>To contact → Contacted → Replied → Call or meeting → Said yes</h3><p>“Not now” keeps them for later. “Do not contact” means never again, and it’s kept so a future import won’t add them back.</p></div>'
        . '<div class="card tone-sky"><span class="k">Contact check</span><h3>Green means checked</h3><p>“Checked on their site” and “Corrected” leads were confirmed on the organization’s own website. “Not checked yet” came from a list: glance at their website first. Bought lists often have old emails.</p></div>'
        . '<div class="card tone-blush"><span class="k">The rules for business email</span><h3>Honest, personal, easy to say no</h3><p>Every ready message says who you are, has a real subject line, offers an easy “not a fit, no follow-up”, and ends with Chirp’s postal address, as US law asks of business email. Never add people to the member newsletter from here.</p></div>'
        . '<div class="card tone-yellow"><span class="k">When they say yes</span><h3>Hand it to the right place</h3><p>Clinicians apply at playchirp.com/clinicians (you approve them in Chirp Pro clinicians). Organizations move to Partners with “Start partner setup”, where setup steps and billing are tracked.</p></div>'
        . '</div>';
}

function leadsScript(): string
{
    $n = $GLOBALS['cspNonce'] ?? '';
    return '<script nonce="' . hubH($n) . '">(function(){var a=document.querySelector("[data-lall]"),c=document.querySelector("[data-lcount]");
function picks(){return document.querySelectorAll("[data-lpick]")}
function upd(){if(!c)return;var n=0;picks().forEach(function(x){if(x.checked)n++});c.textContent=n?n+" selected":"Select"}
document.addEventListener("change",function(e){if(e.target.matches("[data-lpick]"))upd();if(a&&e.target===a){picks().forEach(function(x){x.checked=a.checked});upd()}if(e.target.matches("[data-autosubmit]"))e.target.form.submit()});
var b=document.getElementById("lbody"),p=document.getElementById("lbody-copy");if(b&&p)b.addEventListener("input",function(){p.textContent=b.value});})();</script>';
}

function leadsCss(): string
{
    return '.lstages{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 14px}.lstages a{display:flex;flex-direction:column;min-width:104px;padding:9px 13px;border-radius:14px;background:var(--bg,#fff);border:1px solid var(--hair);text-decoration:none;color:var(--ink);font-size:13px;font-weight:700;line-height:1.2}.lstages a b{font:800 22px/1.1 "Baloo 2",Figtree,sans-serif}.lstages a.on{outline:3px solid var(--ink);outline-offset:-1px}.lstages a.due{background:#ffe3e9;border-color:var(--coral-ink)}
.lfilter{display:flex;gap:8px;flex-wrap:wrap;align-items:center;background:#fff;border:1px solid var(--hair);border-radius:16px;padding:10px 12px}.lfilter .field{width:auto;margin:0;padding:8px 10px;font-size:14px}.lfilter input[type=search]{flex:1 1 240px}
.lchk{display:inline-flex;gap:6px;align-items:center;font-weight:700;font-size:14px}
.lbulk{position:sticky;top:0;z-index:3;display:flex;gap:8px;flex-wrap:wrap;align-items:center;background:var(--page);padding:10px 0}.lbulk .field{width:auto;margin:0;padding:7px 10px;font-size:14px}
.lsum{margin:2px 0 8px}
.ltable{background:#fff;border:1px solid var(--hair);border-radius:16px;overflow:hidden}
.lrow{display:grid;grid-template-columns:26px minmax(0,1.8fr) minmax(0,1fr) minmax(0,.8fr) minmax(0,1.1fr);gap:10px;align-items:center;padding:9px 12px;border-bottom:1px solid var(--hair)}.lrow:last-child{border-bottom:0}.lrow:hover{background:var(--field)}.lrow.isdue{background:#fff5f7}
.lrow input{width:18px;height:18px}.lmain{text-decoration:none;color:var(--ink);min-width:0;line-height:1.3}.lmain b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.lmain small{display:block;color:var(--soft);font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.lmeta{display:flex;gap:4px;flex-wrap:wrap}.lnext{display:flex;flex-direction:column;align-items:flex-start;gap:3px;line-height:1.3}.lnext small{font-size:12.5px;color:var(--soft)}.lnext small.due{color:var(--coral-ink);font-weight:800}
.lbadge{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:800;color:var(--ink);white-space:nowrap}
.lpages{display:flex;gap:12px;align-items:center;justify-content:center;margin:14px 0}
.lback{margin:0 0 6px;font-weight:700}.lback a{text-decoration:none}
.lstagepick{display:flex;gap:8px;align-items:center}.lstagepick .field{margin:0;width:auto;font-weight:800}
.lone{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(280px,1fr);gap:16px;align-items:start;margin-top:12px}.lside{display:flex;flex-direction:column;gap:16px}
.lcheck{margin:0;font-size:14.5px;background:var(--field);border-radius:12px;padding:9px 12px;line-height:1.35}
.lto{display:flex;gap:16px;flex-wrap:wrap;font-size:14.5px}.lreach{align-items:center}.lreach form{display:inline}
.lsent{display:flex;gap:8px;align-items:center;flex-wrap:wrap;background:var(--p-mint);border-radius:14px;padding:10px 12px;font-weight:800}.lsent .field{width:auto;margin:0;padding:8px 10px}
.lnow{margin:0;line-height:1.35}
.lprogs{display:flex;flex-direction:column;gap:12px}.lprog summary{list-style:none;display:flex;cursor:pointer}.lprog summary::-webkit-details-marker{display:none}.lprog summary b{display:block;font:800 19px/1.2 "Baloo 2",Figtree,sans-serif;color:var(--ink)}.lprog summary small{color:var(--soft);font-weight:600;font-size:13.5px}.lprog h3{margin-top:6px;font-size:16px}
@media (max-width:980px){.lone{grid-template-columns:minmax(0,1fr)}.lrow{grid-template-columns:26px minmax(0,1fr) auto}.lrow .lmeta{display:none}.lrow .lnext{grid-column:2/4}}';
}
