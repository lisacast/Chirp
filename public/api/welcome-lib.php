<?php
// Welcome and confirmation emails, signed by Lisa (Chirp's founder) with her photo,
// like a friendly "hi, I'm the person behind this" note. Every email has the
// resources the reader needs, the crisis lines, and a short Gift Chirp P.S.
// Sent as HTML with a plain-text twin. Preview them in Chirp Internal › Welcome emails.
declare(strict_types=1);

const WELCOME_PHOTO = 'https://playchirp.com/api/hub-files/press-lisa-davis-headshot.jpg';
const WELCOME_KINDS = [
    'member' => 'New member (own plan, trial)',
    'gift_member' => 'New member using a gift or group code',
    'gift_payer' => 'Someone who bought a gift',
    'group_payer' => 'Someone who bought group codes',
    'pro' => 'New Chirp Pro clinician',
    'partner' => 'New partner (invoice, Chirp+ or Pro+)',
];

function welcomeBase(): string { return 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com'); }

/**
 * Build one email. $v holds the details for that kind (see WELCOME_KINDS).
 * Returns [subject, html, text].
 */
function welcomeBuild(string $kind, array $v = []): array
{
    $b = welcomeBase();
    $hi = !empty($v['name']) ? 'Hi ' . $v['name'] . ',' : 'Hi there,';
    $intro = [];
    $box = [];      // [title, lines] confirmation details
    $res = [];      // [label, url, what]
    $subject = 'Welcome to Chirp';
    $memberRes = [
        ['Talk to Chirp', $b . '/chat/', 'Say what’s going on in your own words and Chirp walks you through a skill that fits.'],
        ['Skill cards', $b . '/skills/', '26 DBT skills, each with simple steps you can try right now.'],
        ['Quick calm-down tools', $b . '/tools/', 'One-minute tools for when feelings run high.'],
        ['How to use Chirp', $b . '/guide/', 'A short guide to every part of the app.'],
        ['Help right now', $b . '/help/', 'Crisis lines and trusted organizations, any time.'],
    ];
    switch ($kind) {
        case 'member':
            $plan = ($v['plan'] ?? '') === 'yearly' ? 'yearly' : 'monthly';
            $price = $plan === 'yearly' ? '$49.99 a year' : '$4.99 a month';
            $when = $v['trial_end_text'] ?? '';
            $subject = $when ? 'Welcome to Chirp: your free trial has started' : 'Welcome to Chirp: your membership is active';
            $intro[] = 'I’m Lisa, and I started Chirp. I’m so glad you’re here. Chirp is the friend in your pocket for practicing DBT skills right when you need them, whether that’s calming down, getting through a hard moment, or getting ready for a tough conversation.';
            $box = ['Your membership', array_filter([
                'Plan: Chirp ' . ucfirst($plan) . " ({$price}, renews automatically until you cancel)",
                $when ? "Free trial: you won’t be charged today. Your first payment of {$price} is on {$when}, unless you cancel before then." : "Your membership is active at {$price}.",
                'Your login: ' . ($v['email'] ?? ''),
                'To cancel or change your plan anytime: open Chirp, go to Settings and tap “Manage plan, payment or cancel” (' . $b . '/settings/). ' . ($when ? "Cancel before {$when} and you won’t pay anything." : 'You keep Chirp until the end of the time you paid for.'),
            ])];
            $res = array_merge($memberRes, [['Add Chirp to your home screen', $b . '/guide/', 'On iPhone tap Share, then Add to Home Screen. On Android tap the menu, then Install app.']]);
            break;
        case 'gift_member':
            $from = $v['from'] ?? '';
            $subject = 'Welcome to Chirp';
            $intro[] = 'I’m Lisa, and I started Chirp. Welcome! ' . ($from !== '' ? "Your membership comes from {$from}, so it’s all taken care of and there’s nothing for you to pay." : 'Your membership is taken care of, so there’s nothing for you to pay.');
            $intro[] = 'Chirp is a friendly guide for practicing DBT skills for stress, big feelings and relationships. Your chats are never saved, and nobody else sees what you write or practice.';
            $box = ['Your account', ['Your login: ' . ($v['email'] ?? ''), 'Your membership: covered by ' . ($from !== '' ? $from : 'your code') . '.']];
            $res = $memberRes;
            break;
        case 'gift_payer':
            $subject = 'Thank you for giving Chirp';
            $intro[] = 'I’m Lisa, and I started Chirp. Thank you for giving it to someone you care about. That means a lot to me, and I hope it helps.';
            $box = ['Your gift', array_filter([
                !empty($v['code']) ? 'Gift code: ' . $v['code'] : '',
                !empty($v['redeem']) ? 'Redeem link: ' . $v['redeem'] : '',
                'Billing: you’re the billing contact, so receipts come to you. Your card is charged when the gift is opened, then ' . ($v['price'] ?? '$4.99 a month') . ' until you cancel.',
                !empty($v['manage']) ? 'Your private gift page (keep it to yourself): ' . $v['manage'] : '',
            ])];
            $res = [
                ['How Chirp works', $b . '/guide/', 'Share this with them if they’d like a tour before they start.'],
                ['Gift questions', $b . '/faq/', 'Billing, redeeming and privacy, answered.'],
            ];
            break;
        case 'group_payer':
            $subject = 'Your Chirp group is ready';
            $intro[] = 'I’m Lisa, and I started Chirp. Thank you for bringing Chirp to the people you work with. Here’s everything you need to get them started.';
            $box = ['Your group', array_filter([
                !empty($v['group']) ? 'Group: ' . $v['group'] : '',
                !empty($v['codes']) ? 'Codes: ' . $v['codes'] : '',
                'Billing: you’re the billing contact. You pay ' . ($v['price'] ?? '$4.99 a month') . ' for each person who joins, and nothing for unused codes. Your members never get a bill.',
                !empty($v['manage']) ? 'Your private group page (keep it to yourself): ' . $v['manage'] : '',
                'Your dashboard: that private page shows each code as Not used yet or Joined. For members who choose to share, it also shows their minutes and the skills they’ve completed. It never shows chats or moods.',
            ])];
            $res = [
                ['How Chirp works', $b . '/guide/', 'A short tour you can share with your members.'],
                ['Group codes', $b . '/groups/', 'How codes, seats and billing work.'],
                ['Help right now', $b . '/help/', 'Crisis lines and trusted organizations to share.'],
            ];
            break;
        case 'pro':
            $subject = 'Welcome to Chirp Pro';
            $intro[] = 'I’m Lisa, and I started Chirp. Welcome to Chirp Pro. It’s built to help you help others: describe the person you’re supporting, without names, and Chirp suggests skills to practice, walks through a chain, role-plays and builds a practice plan with a printable handout.';
            $box = ['Your account', array_filter([
                'Your login: ' . ($v['email'] ?? ''),
                !empty($v['org']) ? 'Organization: ' . $v['org'] : '',
                'Nothing about your clients is saved. Each consult clears when you sign out, start again, close the tab or step away for 30 minutes.',
                'Linked clients share only time spent and skills practiced, never chats, moods or notes. They make a sharing code in Chirp › Settings › Share my progress.',
            ])];
            $res = [
                ['Open Chirp Pro', $b . '/pro', 'Your consult space, practice plans and My clients.'],
                ['Chirp Pro user guide', $b . '/pro', 'Inside Chirp Pro, open User guide in the menu.'],
                ['Cover Chirp for your clients', $b . '/groups/', 'Buy codes so your clients practice between sessions with no bill of their own.'],
                ['Help right now', $b . '/help/', 'Crisis lines and trusted organizations to share.'],
            ];
            break;
        case 'partner':
            $subject = 'Welcome to Chirp, ' . ($v['group'] ?? 'partner');
            $intro[] = 'I’m Lisa, and I started Chirp. Welcome aboard. I’m grateful to be working with ' . ($v['group'] ?? 'you') . ', and I’m here to make getting started easy for your team and the people you serve.';
            $box = ['Your partnership', array_filter([
                !empty($v['group']) ? 'Partner: ' . $v['group'] : '',
                !empty($v['codes']) ? 'Codes ready: ' . $v['codes'] : '',
                !empty($v['manage']) ? 'Your private partner page (keep it to yourself): ' . $v['manage'] : '',
                'Billing: by invoice under your signed partner agreement.',
                'Your dashboard: that private page shows each code as Not used yet or Joined. For people who choose to share, it also shows their minutes over the last 14 days and the skills they’ve completed. It never shows chats.',
            ])];
            $res = [
                ['How codes work', $b . '/groups/', 'Handing out codes, adding seats and what participants see.'],
                ['How Chirp works', $b . '/guide/', 'A short tour to share with your participants.'],
                ['Help right now', $b . '/help/', 'Crisis lines and trusted organizations.'],
                ['Contact us', 'mailto:partners@playchirp.com', 'partners@playchirp.com reaches me and the Chirp team.'],
            ];
            break;
    }
    $close = in_array($kind, ['pro', 'partner', 'group_payer'], true)
        ? 'If you have questions, just reply to this email. I read every one.'
        : 'If you have questions or ideas, just reply to this email. I read every one.';
    $ps = $kind === 'gift_payer'
        ? 'P.S. Know someone else who could use a little support with big feelings? You can give Chirp again anytime at playchirp.com/gift.'
        : 'P.S. Know someone who could use a little support with big feelings? Give them Chirp. You pay, they just use the app, and their chats stay private. playchirp.com/gift';

    // ----- plain text
    $t = [$hi, ''];
    foreach ($intro as $p) { $t[] = $p; $t[] = ''; }
    if ($box) { $t[] = strtoupper($box[0]); foreach ($box[1] as $l) $t[] = '- ' . $l; $t[] = ''; }
    if ($res) { $t[] = 'EVERYTHING YOU NEED'; foreach ($res as [$l, $u, $w]) $t[] = "- {$l}: {$w} {$u}"; $t[] = ''; }
    $t[] = 'Chirp is an educational skills app, not therapy or an emergency service. In a crisis, call or text 988, text HOME to 741741, or call 911.';
    $t[] = '';
    $t[] = $close;
    $t[] = '';
    $t[] = 'Warmly,';
    $t[] = 'Lisa';
    $t[] = 'Founder, Chirp';
    $t[] = '';
    $t[] = $ps;
    $t[] = '';
    $t[] = 'Chirp · NewPath Innovations, 8282 Calvine Road #1080, Sacramento, CA 95828 · ' . $b;
    $text = implode("\n", $t);

    // ----- HTML (simple tables, inline styles, works in Gmail, Outlook and Apple Mail)
    $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $link = fn($s) => preg_replace_callback('~https://[^\s<()]+[^\s<().,;:]|playchirp\.com/gift~', fn($m) => '<a href="' . (str_starts_with($m[0], 'https://') ? $m[0] : 'https://' . $m[0]) . '" style="color:#6A2FE0">' . $m[0] . '</a>', $e($s));
    $h = '<!doctype html><html><body style="margin:0;background:#F7F6F2;font-family:Figtree,Helvetica,Arial,sans-serif;color:#14121F">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F7F6F2"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #EBE9E3">'
        . '<tr><td style="background:#6A2FE0;padding:18px 24px;color:#ffffff;font-size:22px;font-weight:800">Chirp</td></tr>'
        . '<tr><td style="padding:24px">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:auto"><tr><td style="padding-right:14px;vertical-align:middle"><img src="' . WELCOME_PHOTO . '" width="64" height="64" alt="Lisa" style="border-radius:50%;display:block;border:3px solid #FFCD05"></td>'
        . '<td style="vertical-align:middle;font-size:15px"><b>A note from Lisa</b><br><span style="color:#625F6E">Founder of Chirp</span></td></tr></table>'
        . '<p style="font-size:16px;line-height:1.55;margin:20px 0 12px">' . $e($hi) . '</p>';
    foreach ($intro as $p) $h .= '<p style="font-size:16px;line-height:1.55;margin:0 0 12px">' . $e($p) . '</p>';
    if ($box) {
        $h .= '<div style="background:#F1EAFF;border-left:5px solid #6A2FE0;border-radius:12px;padding:14px 16px;margin:16px 0"><div style="font-weight:800;font-size:15px;margin-bottom:6px">' . $e($box[0]) . '</div>';
        foreach ($box[1] as $l) $h .= '<div style="font-size:14.5px;line-height:1.5;margin:4px 0">' . $link($l) . '</div>';
        $h .= '</div>';
    }
    if ($res) {
        $h .= '<div style="font-weight:800;font-size:17px;margin:20px 0 8px">Everything you need</div>';
        foreach ($res as [$l, $u, $w]) $h .= '<div style="margin:0 0 10px;font-size:15px;line-height:1.45"><a href="' . $e($u) . '" style="color:#6A2FE0;font-weight:700">' . $e($l) . ' →</a><br><span style="color:#3D3A48">' . $e($w) . '</span></div>';
    }
    $h .= '<div style="background:#FFF8DC;border-radius:12px;padding:12px 14px;margin:18px 0;font-size:13.5px;line-height:1.5">Chirp is an educational skills app, not therapy or an emergency service. In a crisis, call or text <b>988</b>, text <b>HOME</b> to <b>741741</b>, or call <b>911</b>.</div>'
        . '<p style="font-size:16px;line-height:1.55;margin:0 0 12px">' . $e($close) . '</p>'
        . '<p style="font-size:16px;line-height:1.4;margin:0 0 18px">Warmly,<br><b>Lisa</b><br><span style="color:#625F6E">Founder, Chirp</span></p>'
        . '<div style="border-top:1px solid #EBE9E3;padding-top:14px;font-size:14.5px;line-height:1.5"><b>P.S.</b> ' . $link(substr($ps, 5)) . '<br><a href="' . $b . '/gift/" style="display:inline-block;margin-top:10px;background:#FFCD05;color:#14121F;text-decoration:none;font-weight:800;border-radius:999px;padding:9px 18px">🎁 Give Chirp</a></div>'
        . '</td></tr><tr><td style="background:#F7F6F2;padding:14px 24px;font-size:12px;color:#625F6E;line-height:1.5">Chirp · NewPath Innovations, 8282 Calvine Road #1080, Sacramento, CA 95828 · <a href="' . $b . '" style="color:#625F6E">playchirp.com</a></td></tr>'
        . '</table></td></tr></table></body></html>';
    return [$subject, $h, $text];
}

/** Send one welcome email as HTML with a plain-text version. */
function welcomeSend(string $to, string $kind, array $v = []): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !isset(WELCOME_KINDS[$kind])) return false;
    [$subject, $html, $text] = welcomeBuild($kind, $v);
    $bd = 'chirp' . bin2hex(random_bytes(8));
    $headers = "From: Lisa at Chirp <support@playchirp.com>\r\nReply-To: support@playchirp.com\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"{$bd}\"";
    $body = "--{$bd}\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
        . "--{$bd}\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
        . "--{$bd}--\r\n";
    $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $ok = @mail($to, $subj, $body, $headers, '-f support@playchirp.com') || @mail($to, $subj, $body, $headers);
    if (!$ok) error_log('Chirp welcome mail failed: ' . $kind);
    return $ok;
}

/** Sample details for previews and tests in Chirp Internal. */
function welcomeSample(string $kind): array
{
    $b = welcomeBase();
    return match ($kind) {
        'member' => ['email' => 'you@example.com', 'plan' => 'monthly', 'trial_end_text' => (new DateTime('+14 days'))->format('l, F j, Y')],
        'gift_member' => ['email' => 'you@example.com', 'from' => 'Morgan'],
        'gift_payer' => ['name' => 'Morgan', 'code' => 'GIFT-ABCD-1234', 'redeem' => $b . '/redeem/#GIFT-ABCD-1234', 'manage' => $b . '/sponsor/#k=…', 'price' => '$4.99 a month'],
        'group_payer' => ['name' => 'Jordan', 'group' => 'Teen Counseling Center', 'codes' => '10', 'manage' => $b . '/sponsor/#k=…', 'price' => '$4.99 a month'],
        'pro' => ['name' => 'Dr. Lee', 'email' => 'you@example.com', 'org' => 'Calm Clinic'],
        'partner' => ['name' => 'Pat', 'group' => 'The Way Out', 'codes' => '25', 'manage' => $b . '/sponsor/#k=…'],
        default => [],
    };
}

/** Chirp Internal page: preview every welcome email and send yourself a test. */
function welcomeAdminView(string $notice): string
{
    $pick = (string) ($_GET['kind'] ?? 'member');
    if (!isset(WELCOME_KINDS[$pick])) $pick = 'member';
    [$subject, $html] = welcomeBuild($pick, welcomeSample($pick));
    $o = hubIntro('Welcome emails', 'Every new member, gift giver, group buyer, clinician and partner gets a welcome from you, with your photo, everything they need to use Chirp, and a short Gift Chirp P.S. They’re sent automatically.');
    if ($notice !== '') $o .= '<div class="okmsg" role="status">' . hubH($notice) . '</div>';
    $o .= '<div class="chips">';
    foreach (WELCOME_KINDS as $k => $l) $o .= '<a class="chip' . ($k === $pick ? ' on' : '') . '" href="/admin?view=welcome&amp;kind=' . $k . '"' . ($k === $pick ? ' aria-current="page" style="background:#14121f;color:#fff"' : '') . '>' . hubH($l) . '</a>';
    $o .= '</div>';
    $o .= '<div class="card" style="margin-top:16px"><div class="k">Subject</div><h3>' . hubH($subject) . '</h3>'
        . '<div style="border:1px solid var(--hair);border-radius:14px;overflow:hidden">' . preg_replace('~^.*?<body[^>]*>|</body>.*$~s', '', $html) . '</div>'
        . '<form method="post" class="row" style="align-items:flex-end"><input type="hidden" name="csrf" value="' . hubH($_SESSION['csrf'] ?? '') . '"><input type="hidden" name="do" value="welcome_test"><input type="hidden" name="kind" value="' . hubH($pick) . '">'
        . '<label style="flex:1;min-width:240px">Send this one to<input class="field" type="email" name="to" required placeholder="you@example.com"></label><button class="btn">Send me a test</button></form>'
        . '<p class="note">Tests use sample details. Real emails fill in the person’s own plan, dates, codes and links.</p></div>';
    return $o;
}

function welcomeAdminPost(): string
{
    $kind = (string) ($_POST['kind'] ?? '');
    $to = trim((string) ($_POST['to'] ?? ''));
    if (!isset(WELCOME_KINDS[$kind]) || !filter_var($to, FILTER_VALIDATE_EMAIL)) return 'Enter an email address to send the test to.';
    return welcomeSend($to, $kind, welcomeSample($kind)) ? "Sent a test to {$to}. It can take a minute to arrive; check spam if you don’t see it." : 'The server didn’t accept the email. Try again in a minute.';
}
