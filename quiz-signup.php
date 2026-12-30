<?php
/**
 * Results from quiz.html.
 * 1. Sends the person the fuller version of their result.
 * 2. Tells Lesley who took the quiz, which result they had, and whether they asked for her notes.
 * 3. Keeps a list in a file above the public website folder.
 */

declare(strict_types=1);

const LESLEY  = 'hello@lesleynase.com';
const SITE    = 'https://lesleynase.com';
const TAGLINE = 'Where Intuition Meets Intention';

function done(int $code): void
{
    http_response_code($code);
    exit;
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    done(405);
}
// Hidden field: people never see it, bots fill it in.
if (!empty($_POST['website'])) {
    done(204);
}

$rewrite = ["If you'd like company while you look at this, The Rewrite is six Monday evenings with me and a small group, January 25 to March 1.", 'See The Rewrite', SITE . '/rewrite.html'];

$results = [
    'steady' => [
        'title' => 'The Steady Pulse',
        'line'  => "You're where you belong, for now.",
        'text'  => [
            "Your work and your inner voice are in step. That's worth noticing, because it's easy to miss when things are going well. You don't need to change because everyone else is.",
            "Your part is to keep listening, so you'll notice if that shifts.",
        ],
        'try'   => ['Write down three moments when you felt like yourself. Where were you? Who were you with? What does that tell you?'],
        'ask'   => 'Do I truly belong here, or am I protecting myself from change?',
        'next'  => ['Come and listen with me. The Pulse is live on Tuesdays at noon ET.', 'Watch The Pulse', 'https://www.youtube.com/@lesleynase1653'],
    ],
    'quiet' => [
        'title' => 'The Quiet Pulse',
        'line'  => 'Your light is on low.',
        'text'  => ["Nothing may be terribly wrong. You may have been doing what's expected for so long that you stopped asking whether it's yours. That voice hasn't left you. It may just need a little quiet to be heard."],
        'try'   => ['Once a day, when you hear yourself say "I always" or "I have to," ask, "Is this still true for me?" You don\'t have to fix anything. Just notice what comes.'],
        'ask'   => 'When did I last feel lit up?',
        'next'  => $rewrite,
    ],
    'racing' => [
        'title' => 'The Racing Pulse',
        'line'  => 'Your body is asking for your attention.',
        'text'  => ["You've been carrying a lot. This may not be the week for a big decision. Steadiness comes first, then clarity."],
        'try'   => [
            'Three times a day, put your hand on your heart and feel your pulse. Breathe in for four and out for six, three times.',
            'Say to yourself, "Steadiness is already in me. I can feel it."',
            'Then choose one thing to put down, even for a day.',
        ],
        'ask'   => 'What do I need before I decide anything?',
        'care'  => "If you've been unwell, very low, or not sleeping, please talk with your doctor or a counselor. You deserve that support. If you ever feel unsafe, reach out right away: in the US, call or text 988, or call your local emergency number.",
    ],
    'rising' => [
        'title' => 'The Rising Pulse',
        'line'  => 'You already know.',
        'text'  => ["Something in you is ready, and what's holding you may be an old story or someone else's voice. You don't have to leap. You do need to take one honest step."],
        'try'   => ['Tell one person you trust what you want to begin. Say it out loud, and notice what happens in your body when you do.'],
        'ask'   => 'Whose voice is telling me to wait?',
        'next'  => $rewrite,
    ],
];

$key   = (string) ($_POST['result'] ?? '');
$email = trim((string) ($_POST['email'] ?? ''));
$name  = (string) ($_POST['name'] ?? '');
$notes = ($_POST['notes'] ?? '') === 'yes';
// Letters, spaces, apostrophes, hyphens and dots only, so the name can't carry links or headers.
$name  = trim((string) preg_replace("/[^\p{L}\p{M} '\x{2019}.\-]/u", '', $name));
$name  = function_exists('mb_substr') ? mb_substr($name, 0, 40) : substr($name, 0, 40);

if (!isset($results[$key]) || $name === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    done(400);
}
$r = $results[$key];

// The list lives one level above the public folder, where visitors can't open it.
$list = null;
if (realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')) === realpath(__DIR__)) {
    $list = dirname(__DIR__) . '/quiz-list.csv';
}
// Each result goes to an address once, so nobody can use the form to flood an inbox.
$repeat = false;
$asked  = false;
if ($list !== null && is_readable($list)) {
    foreach (file($list, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $row = str_getcsv($line, ',', '"', '');
        if (isset($row[3]) && strcasecmp($row[2], $email) === 0) {
            $repeat = $repeat || $row[3] === $key;
            $asked  = $asked || ($row[4] ?? '') === 'notes: yes';
        }
    }
}
// Someone who comes back only to ask for the notes is still recorded.
if ($repeat && (!$notes || $asked)) {
    done(204);
}

$why = $notes
    ? 'You\'re getting this because you took the quiz at lesleynase.com and asked for my occasional notes. If you\'d rather not hear from me, reply "no more" and I\'ll take you off.'
    : "You're getting this one email because you took the quiz at lesleynase.com. It doesn't add you to my mailing list. If you'd like my occasional notes, just reply \"yes please.\"";

// Plain version, for email programs that don't show color.
$text = "Hi {$name},\n\nThank you for taking the time to listen to yourself. Here's what your pulse is telling you today.\n\n"
    . strtoupper($r['title']) . "\n{$r['line']}\n\n" . implode("\n\n", $r['text'])
    . "\n\nTRY THIS WEEK\n" . implode("\n", $r['try'])
    . "\n\nYOUR QUESTION\n{$r['ask']}\n\n"
    . (isset($r['care']) ? $r['care'] . "\n\n" : '')
    . (isset($r['next']) ? "{$r['next'][0]}\n{$r['next'][1]}: {$r['next'][2]}\n\n" : '')
    . "This is where you are today, not who you are. Come back and take it again whenever something shifts.\n\n"
    . "If you'd like to tell me what came up for you, just reply. It comes straight to me.\n\nWith warmth,\nLesley\n\n"
    . "Lesley Nase\n" . TAGLINE . "\n" . SITE . "\n\n"
    . "This quiz is for reflection. It isn't a medical or psychological test.\n\n{$why}\n\n"
    . "Moonspinners Enterprise LLC, PO Box 126, Cambridge, VT 05444\n";

// Color version.
$p     = static fn(string $s): string => '<p style="margin:0 0 16px;font:17px/1.6 Arial,Helvetica,sans-serif;color:#2b2545;">' . h($s) . '</p>';
$label = static fn(string $s): string => '<p style="margin:0 0 4px;font:bold 18px/1.4 Georgia,serif;color:#4b3a9b;">' . h($s) . '</p>';
$tries = implode('', array_map($p, $r['try']));
$care  = isset($r['care']) ? $p($r['care']) : '';
$next  = isset($r['next'])
    ? $p($r['next'][0]) . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 26px;"><tr><td style="background:#d4af37;border-radius:6px;"><a href="' . h($r['next'][2]) . '" style="display:inline-block;padding:14px 24px;font:bold 17px Arial,Helvetica,sans-serif;color:#1b1640;text-decoration:none;">' . h($r['next'][1]) . '</a></td></tr></table>'
    : '';
$html = '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . h($r['title']) . '</title></head>'
    . '<body style="margin:0;padding:0;background:#efeafa;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#efeafa;"><tr><td align="center" style="padding:20px 10px;">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;">'
    . '<tr><td style="background:#171336;"><img src="' . SITE . '/images/quiz-heart-email.jpg" width="600" alt="Book pages curled into the shape of a heart" style="display:block;width:100%;height:auto;border:0;color:#f1ebfa;font:14px Arial,sans-serif;"></td></tr>'
    . '<tr><td style="background:#171336;padding:26px 28px 28px;"><p style="margin:0 0 4px;font:16px/1.5 Arial,Helvetica,sans-serif;color:#e2daf2;">' . h($name) . ', today you have</p>'
    . '<h1 style="margin:0 0 8px;font:italic normal 36px/1.15 Georgia,serif;color:#fbe3a0;">' . h($r['title']) . '</h1>'
    . '<p style="margin:0;font:20px/1.4 Georgia,serif;color:#ffffff;">' . h($r['line']) . '</p></td></tr>'
    . '<tr><td style="padding:28px 28px 8px;">' . $p("Thank you for taking the time to listen to yourself. Here's what your pulse is telling you today.") . implode('', array_map($p, $r['text']))
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 24px;"><tr><td style="background:#efeafa;border-radius:10px;padding:20px 22px 6px;">' . $label('Try this week') . $tries . $label('Your question') . $p($r['ask']) . '</td></tr></table>'
    . $care . $next
    . $p('This is where you are today, not who you are. Come back and take it again whenever something shifts.')
    . $p("If you'd like to tell me what came up for you, just reply. It comes straight to me.")
    . $p('With warmth,') . '<p style="margin:-10px 0 24px;font:italic 28px/1.2 Georgia,serif;color:#4b3a9b;">Lesley</p></td></tr>'
    . '<tr><td style="background:#171336;padding:24px 28px;"><p style="margin:0;font:bold 20px/1.3 Georgia,serif;color:#fbe3a0;">Lesley Nase</p>'
    . '<p style="margin:2px 0 10px;font:15px/1.5 Arial,Helvetica,sans-serif;color:#f1ebfa;">' . TAGLINE . '</p>'
    . '<p style="margin:0 0 18px;font:15px/1.5 Arial,Helvetica,sans-serif;"><a href="' . SITE . '" style="color:#fbe3a0;">lesleynase.com</a></p>'
    . '<p style="margin:0 0 10px;font:13px/1.5 Arial,Helvetica,sans-serif;color:#d5cbea;">This quiz is for reflection. It isn\'t a medical or psychological test.</p>'
    . '<p style="margin:0 0 10px;font:13px/1.5 Arial,Helvetica,sans-serif;color:#d5cbea;">' . h($why) . '</p>'
    . '<p style="margin:0;font:13px/1.5 Arial,Helvetica,sans-serif;color:#d5cbea;">Moonspinners Enterprise LLC, PO Box 126, Cambridge, VT 05444</p>'
    . '<p style="margin:10px 0 0;font:13px/1.5 Arial,Helvetica,sans-serif;color:#d5cbea;">Photograph by Mohammad Ebesh on Unsplash.</p></td></tr>'
    . '</table></td></tr></table></body></html>';

$headers = static fn(string $replyTo, string $type): string => implode("\r\n", [
    'From: Lesley Nase <' . LESLEY . '>',
    'Reply-To: ' . $replyTo,
    'MIME-Version: 1.0',
    'Content-Type: ' . $type,
]);
$encode = static fn(string $s): string => str_replace("\r\n", "\n", quoted_printable_encode(str_replace("\n", "\r\n", $s)));

if (!$repeat) {
    $mark = 'quiz-' . bin2hex(random_bytes(12));
    $body = '';
    foreach (['text/plain' => $text, 'text/html' => $html] as $type => $part) {
        $body .= "--{$mark}\nContent-Type: {$type}; charset=UTF-8\nContent-Transfer-Encoding: quoted-printable\n\n" . $encode($part) . "\n";
    }
    $body .= "--{$mark}--\n";
    if (!mail($email, 'Your result: ' . $r['title'], $body, $headers(LESLEY, "multipart/alternative; boundary=\"{$mark}\""), '-f' . LESLEY)) {
        done(500);
    }
}

$saved = false;
if ($list !== null && ($f = @fopen($list, 'ab'))) {
    flock($f, LOCK_EX);
    $saved = fputcsv($f, [gmdate('Y-m-d H:i') . ' UTC', $name, $email, $key, 'notes: ' . ($notes ? 'yes' : 'no')], ',', '"', '') !== false;
    fclose($f);
}

mail(
    LESLEY,
    'Quiz result: ' . $r['title'],
    "Name: {$name}\nEmail: {$email}\nResult: {$r['title']}\nWants your occasional notes: " . ($notes ? 'YES' : 'no') . "\n\n" . ($saved ? "They're saved on your quiz list too.\n" : "Please add them to your list by hand.\n"),
    $headers($email, 'text/plain; charset=UTF-8') . "\r\nContent-Transfer-Encoding: 8bit",
    '-f' . LESLEY
);

done(204);
