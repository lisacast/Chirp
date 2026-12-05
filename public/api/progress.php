<?php
// Member side of progress sharing (see share-lib.php).
//   GET  ?action=status            -> {sharing, viewers:[{id,name,org,kind,since}], defaults:{talk,by}|null}
//   POST ?action=code              -> {code, expires}  (member gives it to their clinician)
//   POST ?action=group             -> {ok, viewers}  (share with the group that covers this member)
//   POST ?action=unlink {id}       -> {ok}
//   POST ?action=ping   {seconds}  -> {ok, sharing}    (active time, only stored while sharing)
//   POST ?action=skill  {id}       -> {ok, sharing}    (a completed skill, only stored while sharing)
declare(strict_types=1);
require_once __DIR__ . '/share-lib.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$action = (string) ($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$in = [];
if ($method === 'POST') {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) chirpJson(['error' => 'Bad origin'], 403);
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];
}

try {
    $u = chirpCurrentUser(false);
} catch (\Throwable) {
    chirpJson(['error' => 'Not available right now.'], 503);
}
if (!$u || !chirpHasAccess($u)) chirpJson(['error' => 'Please log in.'], 401);
$id = (int) $u['id'];

switch ($action) {
    case 'status':
        $v = shareViewersFor($id);
        $defaults = shareDefaultsFor($v);
        foreach ($v as &$one) unset($one['prefs']);
        unset($one);
        chirpJson(['sharing' => (bool) $v, 'viewers' => $v, 'defaults' => $defaults]);

    case 'code':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        if (chirpThrottle('sharecode', 6)) chirpJson(['error' => 'Please wait a minute before making another code.'], 429);
        chirpJson(shareCreateCode($id));

    case 'group':
        // Start sharing time and skills with the group or partner that covers this member.
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        require_once __DIR__ . '/gift-lib.php';
        $s = !empty($u['seat_id']) ? giftSponsorForUser($u) : null;
        if (!$s || $s['kind'] === 'gift' || !giftSponsorCovers($s)) chirpJson(['error' => 'There\'s no group to share with.'], 400);
        $st = giftDb()->prepare('SELECT label FROM seats WHERE id = ?');
        $st->execute([$u['seat_id']]);
        giftShareStart($s, $id, (string) $st->fetchColumn());
        chirpJson(['ok' => true, 'viewers' => array_map(function ($v) { unset($v['prefs']); return $v; }, shareViewersFor($id))]);

    case 'unlink':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        shareMemberUnlink($id, (int) ($in['id'] ?? 0));
        chirpJson(['ok' => true, 'viewers' => shareViewersFor($id)]);

    case 'ping':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        $secs = max(0, min(90, (int) ($in['seconds'] ?? 0)));
        chirpJson(['ok' => true, 'sharing' => shareRecord($id, shareDay($in), $secs, null)]);

    case 'skill':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        $skill = (string) ($in['id'] ?? '');
        if (!preg_match('/^[a-z0-9-]{2,40}$/', $skill)) chirpJson(['error' => 'bad'], 400);
        chirpJson(['ok' => true, 'sharing' => shareRecord($id, shareDay($in), 0, $skill)]);
}
chirpJson(['error' => 'Unknown action'], 404);

/** The member's own calendar day (sent by the app), within a day of the server's. */
function shareDay(array $in): string
{
    $d = (string) ($in['day'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && abs(strtotime($d . ' 12:00 UTC') - time()) < 2 * 86400) return $d;
    return gmdate('Y-m-d');
}
