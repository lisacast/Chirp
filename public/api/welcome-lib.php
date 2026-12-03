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
 * Returns [subject, html, text]. Warm Chirp palette: cream page, yellow, coral, mint and sky accents, ink text.
 */
function welcomeBuild(string $kind, array $v = []): array
{
    $b = welcomeBase();
    $first = trim((string) ($v['name'] ?? ''));
    $hi = $first !== '' ? "Hi {$first}," : 'Hi there,';
    $T = [ // tile tones: [background, ink]
        'coral' => ['#FFEDE8', '#9A1F0A'], 'sun' => ['#FFF4C2', '#6B4A00'], 'mint' => ['#E3F6EC', '#0B5E37'],
        'sky' => ['#E6F0FF', '#163F94'], 'lilac' => ['#F1EAFF', '#4B22A8'],
    ];
    $memberTiles = [
        ['coral', '🌊', 'Calm down fast', 'Paced breathing and cold water (TIPP) can bring a big feeling down in about a minute.', $b . '/tools/tipp-pace', 'Try it now'],
        ['sun', '💬', 'Talk it through', 'Tell Chirp what happened in your own words. It picks a skill that fits and walks you through it.', $b . '/chat/', 'Start a chat'],
        ['mint', '🔗', 'Understand what happened', 'Chain analysis goes link by link and shows where a skill could change things next time.', $b . '/tools/chain-analysis', 'Open the tool'],
    ];
    $memberSteps = [
        ['Put Chirp on your home screen', 'iPhone: tap Share, then Add to Home Screen. Android: tap the menu, then Install app. It opens in one tap after that.'],
        ['Choose how Chirp talks', 'Pick everyday words or DBT terms when you start a chat. You don’t need to know DBT to begin.'],
        ['Try one skill today', 'Even one minute counts. Small, regular practice is what makes skills show up when you need them.'],
    ];
    $memberTrust = ['🔒 Chats are never saved', '🚫 No ads or trackers', '🧭 Built on DBT skills'];
    $cta = ['Open Chirp', $b . '/lobby/'];
    $tiles = []; $steps = []; $stepsTitle = 'Your first five minutes'; $box = []; $trust = $memberTrust;
    $links = [['How to use Chirp', $b . '/guide/'], ['Questions and answers', $b . '/faq/'], ['Contact us', $b . '/contact/'], ['Help right now', $b . '/help/']];

    switch ($kind) {
        case 'member':
            $plan = ($v['plan'] ?? '') === 'yearly' ? 'yearly' : 'monthly';
            $price = $plan === 'yearly' ? '$49.99 a year' : '$4.99 a month';
            $when = (string) ($v['trial_end_text'] ?? '');
            $subject = $when ? 'Welcome to Chirp: your free trial has started' : 'Welcome to Chirp: your membership is active';
            $pre = 'Three ways to start today, and everything about your plan.';
            $head = 'You’re in. Let’s make hard moments a little easier.';
            $intro = 'I’m Lisa, and I started Chirp. I’m so glad you’re here. Chirp is a skills coach in your pocket, for calming down, getting through a hard moment, or understanding why something keeps happening.';
            $tiles = $memberTiles; $steps = $memberSteps;
            $box = ['Your plan, in plain words', array_values(array_filter([
                ['Plan', 'Chirp ' . ucfirst($plan) . ", {$price}. It renews on its own until you cancel."],
                $when ? ['Free trial', "You won’t be charged today. Your first payment of {$price} is on {$when}. Cancel before then and you pay nothing."] : ['Status', "Your membership is active at {$price}."],
                ['Your login', (string) ($v['email'] ?? '')],
                ['Cancel or change', 'Anytime in Chirp › Settings › Manage plan, payment or cancel: ' . $b . '/settings/'],
            ]))];
            $trust[] = '✋ Cancel anytime';
            break;
        case 'gift_member':
            $from = (string) ($v['from'] ?? '');
            $subject = 'Welcome to Chirp';
            $pre = 'Your membership is covered. Here’s how to get the most from it.';
            $head = 'Welcome! Your Chirp is all set.';
            $intro = 'I’m Lisa, and I started Chirp. ' . ($from !== '' ? "Your membership comes from {$from}, so there’s nothing for you to pay." : 'Your membership is covered, so there’s nothing for you to pay.') . ' Chirp is a skills coach for stress, big feelings and relationships, there whenever you need it.';
            $tiles = $memberTiles; $steps = $memberSteps;
            $box = ['Your account', [['Your login', (string) ($v['email'] ?? '')], ['Covered by', $from !== '' ? $from : 'your code'], ['Your privacy', 'Nobody else sees what you write or practice. If you choose to share with a group, they see only minutes and skills, never chats.']]];
            break;
        case 'gift_payer':
            $subject = 'Thank you for giving Chirp';
            $pre = 'Your gift is ready to send. Here’s everything you need.';
            $head = 'Thank you. Your gift is ready.';
            $intro = 'I’m Lisa, and I started Chirp. Giving someone skills for hard moments is a lovely thing to do, and I hope it helps them. Here’s how it works from here.';
            $stepsTitle = 'Three easy steps';
            $steps = [
                ['Send or print the gift', 'Use your private gift page to email it or print a card with the code.'],
                ['They open it in a minute', 'They go to playchirp.com/redeem, enter the code and make their own login.'],
                ['Billing starts only when it’s opened', 'Your card is charged from that day, and you can cancel anytime from your gift page.'],
            ];
            $box = ['Your gift', array_values(array_filter([
                !empty($v['code']) ? ['Gift code', (string) $v['code']] : null,
                !empty($v['redeem']) ? ['Redeem link', (string) $v['redeem']] : null,
                ['Price', ($v['price'] ?? '$4.99 a month') . ' once opened, until you cancel'],
                !empty($v['manage']) ? ['Your private page', (string) $v['manage'] . ' (keep this link to yourself)'] : null,
                ['Their privacy', 'You’re the billing contact only. You never see their chats, moods or progress.'],
            ]))];
            $trust = ['🔒 Their chats are never saved', '🧾 Receipts come to you', '✋ Cancel anytime'];
            $cta = ['Open your gift page', (string) ($v['manage'] ?? $b . '/sponsor/')];
            $links = [['How Chirp works', $b . '/guide/'], ['Gift questions', $b . '/faq/'], ['Help right now', $b . '/help/']];
            break;
        case 'group_payer':
            $subject = 'Your Chirp group is ready';
            $pre = 'Your codes are ready. Here’s how to bring people on.';
            $head = 'Your Chirp group is all set.';
            $intro = 'I’m Lisa, and I started Chirp. Thank you for bringing Chirp to the people you support. Getting them started takes a couple of minutes.';
            $stepsTitle = 'How to bring people on';
            $steps = [
                ['Hand out the codes', 'Print them or copy them from your private group page. Each code is for one person.'],
                ['They join in a minute', 'They go to playchirp.com/redeem, enter a code and make their own login. They never get a bill.'],
                ['Watch progress on your dashboard', 'Each code shows Not used yet or Joined. People who choose to share show minutes and skills, never chats.'],
            ];
            $box = ['Your group', array_values(array_filter([
                !empty($v['group']) ? ['Group', (string) $v['group']] : null,
                !empty($v['codes']) ? ['Codes', (string) $v['codes'] . ' ready to hand out'] : null,
                ['Billing', 'You pay ' . ($v['price'] ?? '$4.99 a month') . ' for each person who joins, and nothing for unused codes.'],
                !empty($v['manage']) ? ['Your dashboard', (string) $v['manage'] . ' (keep this link to yourself)'] : null,
            ]))];
            $trust = ['🔒 Chats are never shared', '📊 Minutes and skills only', '🧾 Pay only for people who join'];
            $cta = ['Open your group dashboard', (string) ($v['manage'] ?? $b . '/sponsor/')];
            $links = [['How Chirp works (to share)', $b . '/guide/'], ['How group codes work', $b . '/groups/'], ['Help right now', $b . '/help/']];
            break;
        case 'pro':
            $subject = 'Welcome to Chirp Pro';
            $pre = 'Your consult space is ready. Here’s how to get started.';
            $head = 'Welcome to Chirp Pro.';
            $intro = 'I’m Lisa, and I started Chirp. Chirp Pro is built to help you help others: describe the person you support, without names, and get skill ideas, a chain walk-through, role-plays and a practice plan with a printable handout.';
            $tiles = [
                ['sun', '🧠', 'Consult', 'Describe the situation in plain words and get DBT skill suggestions that fit.', $b . '/pro', 'Open Chirp Pro'],
                ['mint', '📝', 'Practice plan', 'Turn the session into a clear plan and a handout your client can take home.', $b . '/pro', 'Make a plan'],
                ['sky', '👥', 'My clients', 'See linked clients’ minutes and skills practiced between sessions. Never their chats.', $b . '/pro', 'See clients'],
            ];
            $stepsTitle = 'Getting started';
            $steps = [
                ['Try one consult', 'Leave out names and details that identify anyone. Nothing about clients is saved.'],
                ['Link a client', 'They make a sharing code in Chirp › Settings › Share my progress and give it to you.'],
                ['Cover Chirp for clients', 'Group codes let clients practice between sessions with no bill of their own.'],
            ];
            $box = ['Your account', array_values(array_filter([
                ['Your login', (string) ($v['email'] ?? '')],
                !empty($v['org']) ? ['Organization', (string) $v['org']] : null,
                ['Privacy', 'Each consult clears when you sign out, start again, close the tab or step away for 30 minutes.'],
            ]))];
            $trust = ['🔒 Consults are never saved', '📊 Clients share minutes and skills only', '🧭 Built on DBT skills'];
            $cta = ['Open Chirp Pro', $b . '/pro'];
            $links = [['Group codes for clients', $b . '/groups/'], ['Help right now', $b . '/help/']];
            break;
        case 'partner':
        default:
            $g = (string) ($v['group'] ?? 'your organization');
            $subject = 'Welcome to Chirp, ' . $g;
            $pre = 'Your codes and dashboard are ready. Here’s how to roll out Chirp.';
            $head = 'Welcome aboard. Let’s get your people started.';
            $intro = "I’m Lisa, and I started Chirp. I’m grateful to be working with {$g}. Here’s a simple way to roll Chirp out to your team and the people you serve.";
            $stepsTitle = 'Your rollout in three steps';
            $steps = [
                ['Share the codes', 'Print or copy them from your private partner page. Each code is for one person.'],
                ['People join in a minute', 'They go to playchirp.com/redeem, enter a code and make their own login. Sharing minutes and skills with you is pre-ticked, and they can change it.'],
                ['Check your dashboard weekly', 'See who has joined, minutes over the last 14 days and skills completed. Never chats.'],
            ];
            $box = ['Your partnership', array_values(array_filter([
                ['Partner', $g],
                !empty($v['codes']) ? ['Codes', (string) $v['codes'] . ' ready to hand out'] : null,
                !empty($v['manage']) ? ['Your dashboard', (string) $v['manage'] . ' (keep this link to yourself)'] : null,
                ['Billing', 'By invoice, under your signed partner agreement.'],
            ]))];
            $trust = ['🔒 Chats are never shared', '📊 Minutes and skills only', '🛡️ COPPA-minded, 13+'];
            $cta = ['Open your partner dashboard', (string) ($v['manage'] ?? $b . '/sponsor/')];
            $links = [['How Chirp works (to share)', $b . '/guide/'], ['How codes work', $b . '/groups/'], ['Write to us', 'mailto:partners@playchirp.com']];
            break;
    }
    $ps = $kind === 'gift_payer'
        ? 'Know someone else who could use a little support with big feelings? You can give Chirp again anytime.'
        : 'Know someone who could use a little support with big feelings? Give them Chirp. You pay, they just use the app, and their chats stay private.';
    $crisis = 'Chirp is an educational skills app, not therapy or an emergency service. In a crisis, call or text 988, text HOME to 741741, or call 911.';

    // ----- plain text
    $t = [$hi, '', $intro, ''];
    if ($tiles) { $t[] = 'THREE WAYS TO START'; foreach ($tiles as [, , $h, $d, $u]) $t[] = "- {$h}: {$d} {$u}"; $t[] = ''; }
    if ($steps) { $t[] = strtoupper($stepsTitle); foreach ($steps as $i => [$h, $d]) $t[] = ($i + 1) . ". {$h}. {$d}"; $t[] = ''; }
    if ($box) { $t[] = strtoupper($box[0]); foreach ($box[1] as [$k, $val]) $t[] = "- {$k}: {$val}"; $t[] = ''; }
    $t[] = 'USEFUL LINKS'; foreach ($links as [$l, $u]) $t[] = "- {$l}: {$u}"; $t[] = '';
    $t[] = $crisis; $t[] = '';
    $t[] = 'If you have a question, just reply to this email. I read every one.'; $t[] = '';
    $t[] = 'Warmly,'; $t[] = 'Lisa'; $t[] = 'Founder, Chirp'; $t[] = '';
    $t[] = "P.S. {$ps} https://playchirp.com/gift"; $t[] = '';
    $t[] = 'Chirp · NewPath Innovations, 8282 Calvine Road #1080, Sacramento, CA 95828 · ' . $b;
    $text = implode("\n", $t);

    // ----- HTML (tables and inline styles so it looks right in Gmail, Outlook and Apple Mail)
    $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $link = fn($s) => preg_replace_callback('~https://[^\s<()]+[^\s<().,;:]~', fn($m) => '<a href="' . $m[0] . '" style="color:#0B5E8A;word-break:break-all">' . $m[0] . '</a>', $e($s));
    $font = "font-family:Figtree,'Segoe UI',Helvetica,Arial,sans-serif";
    $btn = fn($label, $url, $bg = '#FFCD05', $fg = '#14121F') => '<a href="' . $e($url) . '" style="display:inline-block;background:' . $bg . ';color:' . $fg . ';text-decoration:none;font-weight:800;font-size:16px;border-radius:999px;padding:13px 26px">' . $e($label) . ' →</a>';
    $h = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"></head>'
        . '<body style="margin:0;padding:0;background:#FBF6EC;' . $font . ';color:#14121F">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . $e($pre) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF6EC"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px">'
        // brand row
        . '<tr><td style="padding:0 4px 14px"><table role="presentation" cellpadding="0" cellspacing="0" style="width:auto"><tr><td style="vertical-align:middle;padding-right:8px"><img src="https://playchirp.com/mascot-128.png" width="36" height="36" alt="" style="display:block"></td><td style="vertical-align:middle;font-size:24px;font-weight:800;letter-spacing:-.02em">Chirp</td></tr></table></td></tr>'
        // card
        . '<tr><td style="background:#ffffff;border-radius:22px;border:1px solid #EFE6D4;overflow:hidden">'
        . '<div style="height:8px;background:#FFCD05;font-size:0;line-height:0">&nbsp;</div>'
        . '<div style="padding:28px 28px 8px">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:auto"><tr><td style="vertical-align:middle;padding-right:14px"><img src="' . WELCOME_PHOTO . '" width="72" height="72" alt="Lisa" style="display:block;border-radius:50%;border:3px solid #FFCD05"></td>'
        . '<td style="vertical-align:middle;font-size:14px;line-height:1.4;color:#4A4657"><b style="color:#14121F;font-size:15px">A welcome note from Lisa</b><br>Founder of Chirp</td></tr></table>'
        . '<h1 style="font-size:27px;line-height:1.2;margin:22px 0 12px;font-weight:800;letter-spacing:-.01em">' . $e($head) . '</h1>'
        . '<p style="font-size:16px;line-height:1.6;margin:0 0 6px">' . $e($hi) . '</p>'
        . '<p style="font-size:16px;line-height:1.6;margin:0 0 20px">' . $e($intro) . '</p>'
        . '<div style="margin:0 0 24px">' . $btn($cta[0], $cta[1]) . '</div>';
    // trust row
    $h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;background:#F6F3EC;border-radius:14px"><tr><td style="padding:10px 10px 4px;font-size:13.5px;color:#2B2838;font-weight:700">' . implode('', array_map(fn($x) => '<span style="display:inline-block;white-space:nowrap;background:#ffffff;border-radius:999px;padding:5px 12px;margin:0 6px 6px 0">' . $e($x) . '</span>', $trust)) . '</td></tr></table>';
    if ($tiles) {
        $h .= '<h2 style="font-size:19px;margin:0 0 12px;font-weight:800">' . ($kind === 'pro' ? 'What you can do' : 'Three ways to start today') . '</h2>';
        foreach ($tiles as [$tone, $ic, $th, $td, $tu, $tl]) {
            [$bg, $ink] = $T[$tone];
            $h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 10px;background:' . $bg . ';border-radius:16px"><tr>'
                . '<td style="width:48px;vertical-align:top;padding:16px 0 16px 16px;font-size:26px;line-height:1">' . $ic . '</td>'
                . '<td style="padding:14px 16px 14px 10px;vertical-align:top"><div style="font-weight:800;font-size:16.5px;color:' . $ink . '">' . $e($th) . '</div>'
                . '<div style="font-size:14.5px;line-height:1.5;margin:3px 0 6px;color:#2B2838">' . $e($td) . '</div>'
                . '<a href="' . $e($tu) . '" style="font-weight:800;font-size:14.5px;color:' . $ink . '">' . $e($tl) . ' →</a></td></tr></table>';
        }
        $h .= '<div style="height:14px"></div>';
    }
    if ($steps) {
        $h .= '<h2 style="font-size:19px;margin:0 0 12px;font-weight:800">' . $e($stepsTitle) . '</h2>';
        $cols = ['#FFCD05', '#FF8A6B', '#3CC98A'];
        foreach ($steps as $i => [$sh, $sd]) {
            $h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 12px"><tr>'
                . '<td style="width:40px;vertical-align:top"><div style="width:30px;height:30px;border-radius:50%;background:' . $cols[$i % 3] . ';color:#14121F;font-weight:800;font-size:15px;line-height:30px;text-align:center">' . ($i + 1) . '</div></td>'
                . '<td style="vertical-align:top;font-size:15px;line-height:1.5"><b>' . $e($sh) . '</b><br><span style="color:#3D3A48">' . $e($sd) . '</span></td></tr></table>';
        }
        $h .= '<div style="height:12px"></div>';
    }
    if ($box) {
        $h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 22px;border:2px solid #14121F;border-radius:16px"><tr><td style="padding:16px 18px">'
            . '<div style="font-weight:800;font-size:16.5px;margin:0 0 8px">' . $e($box[0]) . '</div>';
        foreach ($box[1] as [$k, $val]) $h .= '<div style="font-size:14.5px;line-height:1.5;margin:0 0 6px"><b style="color:#4A4657">' . $e($k) . ':</b> ' . $link($val) . '</div>';
        $h .= '</td></tr></table>';
    }
    // useful links + help
    $h .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 22px;background:#E6F0FF;border-radius:16px"><tr><td style="padding:16px 18px">'
        . '<div style="font-weight:800;font-size:16.5px;color:#163F94;margin:0 0 8px">Help is always close</div>'
        . '<div style="font-size:14.5px;line-height:1.5;margin:0 0 10px;color:#2B2838">Questions about the app or your account? Just reply to this email. I read every one, and you’ll hear back from a real person.</div>'
        . '<div style="font-size:14.5px;line-height:1.9">' . implode(' &nbsp;·&nbsp; ', array_map(fn($l) => '<a href="' . $e($l[1]) . '" style="color:#163F94;font-weight:700">' . $e($l[0]) . '</a>', $links)) . '</div>'
        . '<div style="font-size:13px;line-height:1.5;margin:10px 0 0;color:#3D3A48">' . str_replace(['988', 'HOME', '741741', '911'], ['<b>988</b>', '<b>HOME</b>', '<b>741741</b>', '<b>911</b>'], $e($crisis)) . '</div>'
        . '</td></tr></table>';
    // signature
    $h .= '<table role="presentation" cellpadding="0" cellspacing="0" style="width:auto;margin:0 0 24px"><tr><td style="vertical-align:middle;padding-right:12px"><img src="' . WELCOME_PHOTO . '" width="48" height="48" alt="" style="display:block;border-radius:50%"></td>'
        . '<td style="vertical-align:middle;font-size:15.5px;line-height:1.4">Warmly,<br><b style="font-size:17px">Lisa</b><br><span style="color:#625F6E;font-size:13.5px">Founder, Chirp</span></td></tr></table>'
        . '</div>'
        // P.S. gift
        . '<div style="background:#FFF4C2;padding:20px 28px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="width:46px;vertical-align:top;font-size:30px;line-height:1">🎁</td>'
        . '<td style="vertical-align:top;font-size:15px;line-height:1.5"><b>P.S.</b> ' . $e($ps) . '<div style="margin-top:12px">' . $btn('Give Chirp', 'https://playchirp.com/gift/', '#14121F', '#ffffff') . '</div></td></tr></table></div>'
        . '</td></tr>'
        . '<tr><td style="padding:16px 8px;font-size:12px;line-height:1.6;color:#6E6A7A;text-align:center">Chirp · NewPath Innovations, 8282 Calvine Road #1080, Sacramento, CA 95828<br><a href="' . $b . '" style="color:#6E6A7A">playchirp.com</a> · You’re getting this because you joined Chirp or bought it for others.</td></tr>'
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
