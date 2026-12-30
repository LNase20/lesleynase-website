<?php
/**
 * Results from quiz.html.
 * 1. Sends the person the fuller version of their result.
 * 2. Tells Lesley who took the quiz and which result they had.
 * 3. Keeps a list in a file above the public website folder.
 */

declare(strict_types=1);

const LESLEY = 'hello@lesleynase.com';

function done(int $code): void
{
    http_response_code($code);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    done(405);
}
// Hidden field: people never see it, bots fill it in.
if (!empty($_POST['website'])) {
    done(204);
}

$rewrite = "If you'd like company while you look at this, The Rewrite is six Monday evenings with me and a small group, January 25 to March 1:\nhttps://lesleynase.com/rewrite.html";

$results = [
    'steady' => ['The Steady Pulse', <<<TXT
You're where you belong, for now.

Your work and your inner voice are in step. That's worth noticing, because it's easy to miss when things are going well. You don't need to change because everyone else is.

Your part is to keep listening, so you'll notice if that shifts.

Try this week: write down three moments when you felt like yourself. Where were you? Who were you with? What does that tell you?

Your question: Do I truly belong here, or am I protecting myself from change?

Come and listen with me. The Pulse is live on Tuesdays at noon ET:
https://www.youtube.com/@lesleynase1653
TXT],
    'quiet' => ['The Quiet Pulse', <<<TXT
Your light is on low.

Nothing may be terribly wrong. You may have been doing what's expected for so long that you stopped asking whether it's yours. That voice hasn't left you. It may just need a little quiet to be heard.

Try this week: once a day, when you hear yourself say "I always" or "I have to," ask, "Is this still true for me?" You don't have to fix anything. Just notice what comes.

Your question: When did I last feel lit up?

{$rewrite}
TXT],
    'racing' => ['The Racing Pulse', <<<TXT
Your body is asking for your attention.

You've been carrying a lot. This may not be the week for a big decision. Steadiness comes first, then clarity.

Try this week, three times a day:

- Put your hand on your heart and feel your pulse.
- Breathe in for four and out for six. Do that three times.
- Say to yourself, "Steadiness is already in me. I can feel it."

Then choose one thing to put down, even for a day.

Your question: What do I need before I decide anything?

If you've been unwell, very low, or not sleeping, please talk with your doctor or a counselor. You deserve that support. If you ever feel unsafe, reach out right away: in the US, call or text 988, or call your local emergency number.
TXT],
    'rising' => ['The Rising Pulse', <<<TXT
You already know.

Something in you is ready, and what's holding you may be an old story or someone else's voice. You don't have to leap. You do need to take one honest step.

Try this week: tell one person you trust what you want to begin. Say it out loud, and notice what happens in your body when you do.

Your question: Whose voice is telling me to wait?

{$rewrite}
TXT],
];

$key   = (string) ($_POST['result'] ?? '');
$email = trim((string) ($_POST['email'] ?? ''));
$name  = (string) ($_POST['name'] ?? '');
// Letters, spaces, apostrophes, hyphens and dots only, so the name can't carry links or headers.
$name  = trim((string) preg_replace("/[^\p{L}\p{M} '\x{2019}.\-]/u", '', $name));
$name  = function_exists('mb_substr') ? mb_substr($name, 0, 40) : substr($name, 0, 40);

if (!isset($results[$key]) || $name === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    done(400);
}
[$title, $body] = $results[$key];

// The list lives one level above the public folder, where visitors can't open it.
$list = null;
if (realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')) === realpath(__DIR__)) {
    $list = dirname(__DIR__) . '/quiz-list.csv';
}
// Each result goes to an address once, so nobody can use the form to flood an inbox.
if ($list !== null && is_readable($list)) {
    foreach (file($list, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $row = str_getcsv($line, ',', '"', '');
        if (isset($row[3]) && strcasecmp($row[2], $email) === 0 && $row[3] === $key) {
            done(204);
        }
    }
}

$headers = static fn(string $replyTo): string => implode("\r\n", [
    'From: Lesley Nase <' . LESLEY . '>',
    'Reply-To: ' . $replyTo,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
]);

$note = <<<TXT
Hi {$name},

Thank you for taking the time to listen to yourself. Here's what your pulse is telling you today.

{$title}

{$body}

This is where you are today, not who you are. Come back and take it again whenever something shifts.

If you'd like to tell me what came up for you, just reply. It comes straight to me.

With warmth,
Lesley

This quiz is for reflection. It isn't a medical or psychological test.

You're getting this because you took the quiz at lesleynase.com. I'll send occasional notes. If you'd rather not hear from me, reply "no more" and I'll take you off.

Moonspinners Enterprise LLC
PO Box 126, Cambridge, VT 05444
TXT;

if (!mail($email, 'Your result: ' . $title, str_replace("\r\n", "\n", $note), $headers(LESLEY), '-f' . LESLEY)) {
    done(500);
}

$saved = false;
if ($list !== null && ($f = @fopen($list, 'ab'))) {
    flock($f, LOCK_EX);
    $saved = fputcsv($f, [gmdate('Y-m-d H:i') . ' UTC', $name, $email, $key], ',', '"', '') !== false;
    fclose($f);
}

mail(
    LESLEY,
    'Quiz result: ' . $title,
    "Name: {$name}\nEmail: {$email}\nResult: {$title}\n\n" . ($saved ? "They're saved on your quiz list too.\n" : "Please add them to your list by hand.\n"),
    $headers($email),
    '-f' . LESLEY
);

done(204);
