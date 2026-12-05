<?php
// Chirp Pro "My clients": a clinician's own account and the clients who shared their
// progress with them (time spent and skills completed only). Called from pro.php
// (POST /pro?do=clients) for a signed-in, approved clinician. Accounts are made by
// requesting setup on the public page (pro-account.php), not here. See share-lib.php.
declare(strict_types=1);
defined('CHIRP_PRO') || exit;
require_once __DIR__ . '/share-lib.php';

function proClientsApi(): never
{
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];
    $act = (string) ($in['act'] ?? 'me');
    try {
        shareDb();
    } catch (\Throwable $e) {
        error_log('Chirp Pro clients DB: ' . $e->getMessage());
        proJson(['error' => 'Client sharing isn’t available right now. Please try again soon.'], 503);
    }
    $me = shareCurrentViewer('pro');
    $pub = fn(array $v) => ['name' => $v['name'], 'org' => $v['org'], 'email' => $v['email'], 'prefs' => (object) shareCleanPrefs(json_decode((string) ($v['prefs'] ?? '{}'), true))];

    if ($act === 'signup' || $act === 'login') {
        if (chirpThrottle('proacct', 8)) proJson(['error' => 'Too many tries. Please wait a minute.'], 429);
        if ($act === 'signup') proJson(['error' => 'New accounts start with Request setup at playchirp.com/pro.'], 400);
        if (false) {
            [$v, $err] = shareViewerCreate('pro', (string) ($in['email'] ?? ''), (string) ($in['password'] ?? ''), (string) ($in['name'] ?? ''), (string) ($in['org'] ?? ''));
            if (!$v) proJson(['error' => $err], 400);
            require_once __DIR__ . '/welcome-lib.php';
            welcomeSend((string) $v['email'], 'pro', ['name' => (string) ($v['name'] ?? ''), 'email' => (string) $v['email'], 'org' => (string) ($v['org'] ?? '')]);
        } else {
            $v = shareViewerLogin('pro', (string) ($in['email'] ?? ''), (string) ($in['password'] ?? ''));
            if (!$v) proJson(['error' => 'That email and password don’t match. Please try again.'], 400);
        }
        shareViewerSignIn((int) $v['id']);
        proJson(['me' => $pub($v), 'clients' => shareClients((int) $v['id'])]);
    }
    if ($act === 'logout') { shareViewerSignOut(); proJson(['ok' => true]); }
    if (!$me) proJson(['me' => null]);
    $vid = (int) $me['id'];

    switch ($act) {
        case 'redeem':
            if (chirpThrottle('proredeem', 10)) proJson(['error' => 'Too many tries. Please wait a minute.'], 429);
            if (progLimited(proAcctCurrent()) && count(shareClients($vid)) >= PROG_CLIENT_LIMIT) proJson(['error' => 'Your free Clinician Program year includes up to ' . PROG_CLIENT_LIMIT . ' linked clients. Choose a plan on the Start page to link your whole caseload.'], 400);
            [$ok, $msg] = shareRedeem($vid, (string) ($in['code'] ?? ''), (string) ($in['label'] ?? ''));
            if (!$ok) proJson(['error' => $msg], 400);
            chirpCount(['pro_client_linked' => 1]);
            break;
        case 'unlink':
            shareViewerUnlink($vid, (int) ($in['id'] ?? 0));
            break;
        case 'prefs':
            if (progLimited(proAcctCurrent())) proJson(['error' => 'Default settings come with a paid plan. Choose one on the Start page to unlock them.'], 400);
            $me['prefs'] = json_encode(shareViewerSetPrefs($vid, is_array($in['prefs'] ?? null) ? $in['prefs'] : []));
            break;
        case 'relabel':
            shareRelabel($vid, (int) ($in['id'] ?? 0), (string) ($in['label'] ?? ''));
            break;
    }
    proJson(['me' => $pub($me), 'clients' => shareClients($vid)]);
}
