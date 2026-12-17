<?php
/**
 * Sign-ups from rewrite.html.
 * 1. Emails Lesley the person's name and address.
 * 2. Sends the person Lesley's first note.
 * 3. Keeps a copy of the list in a file above the public website folder.
 *
 * To add the payment link to the first note, paste it between the quotes of PAY_LINK.
 */

declare(strict_types=1);

const LESLEY = 'hello@lesleynase.com';
const PAY_LINK = 'https://buy.stripe.com/aFa8wO0Qng4n7Gj7Xe3oA0r';

function back(string $status): void
{
    header('Location: rewrite.html?' . $status . '=1#join', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    back('problem');
}
// Hidden field: people never see it, bots fill it in.
if (!empty($_POST['website'])) {
    back('joined');
}

$email = trim((string) ($_POST['email'] ?? ''));
$name  = (string) ($_POST['name'] ?? '');
// Letters, spaces, apostrophes, hyphens and dots only, so the name can't carry links or headers.
$name  = trim((string) preg_replace("/[^\p{L}\p{M} '\x{2019}.\-]/u", '', $name));
$name  = function_exists('mb_substr') ? mb_substr($name, 0, 40) : substr($name, 0, 40);

if ($name === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    back('problem');
}

// The list lives one level above the public folder, where visitors can't open it.
$list = null;
if (realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')) === realpath(__DIR__)) {
    $list = dirname(__DIR__) . '/rewrite-waiting-list.csv';
}
$already = false;
if ($list !== null && is_readable($list)) {
    foreach (file($list, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $row = str_getcsv($line, ',', '"', '');
        if (isset($row[2]) && strcasecmp($row[2], $email) === 0) {
            $already = true;
            break;
        }
    }
}
if ($already) {
    back('joined');
}

$saved = false;
if ($list !== null && ($f = @fopen($list, 'ab'))) {
    flock($f, LOCK_EX);
    $saved = fputcsv($f, [gmdate('Y-m-d H:i') . ' UTC', $name, $email], ',', '"', '') !== false;
    fclose($f);
}

$headers = static fn(string $replyTo): string => implode("\r\n", [
    'From: Lesley Nase <' . LESLEY . '>',
    'Reply-To: ' . $replyTo,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
]);

$told = mail(
    LESLEY,
    'New sign-up for The Rewrite',
    "Name: {$name}\nEmail: {$email}\n\n" . ($saved ? "They're saved on your list too.\n" : "Please add them to your list by hand.\n"),
    $headers($email),
    '-f' . LESLEY
);

$place = PAY_LINK !== ''
    ? "If you already know this is for you, you can save your seat here:\n" . PAY_LINK . "\nIt's \$162 for all six weeks.\n\nIf you're still feeling into it, that's fine too. I'll write a few more times before we begin."
    : "I'll write again soon with how to save your place. It's \$162 for all six weeks, and there's nothing to decide today.";

$note = <<<TXT
Hi {$name},

I'm so glad you're here. Thank you for signing up for The Rewrite. Seating is limited to 16 people, and your seat is saved once you pay.

Here's one question to carry with you until we meet. It's one I ask myself:

Is that still true for me?

The next time you hear yourself say "I always" or "I could never," place your hand on your heart, take three slow breaths, and ask. You don't have to fix anything. Just notice what comes.

Here's what's ahead:

- Six Mondays at 7 PM ET, January 25 to March 1
- Live on Zoom, 75 to 90 minutes each
- A small group of up to 16 people

{$place}

Questions? Just reply. It comes straight to me.

With warmth,
Lesley

You're getting this because you signed up at lesleynase.com. If you'd rather not hear from me, reply "no more" and I'll take you off.

Moonspinners Enterprise LLC
PO Box 126, Cambridge, VT 05444
TXT;

mail($email, "Thank you for signing up for The Rewrite", str_replace("\r\n", "\n", $note), $headers(LESLEY), '-f' . LESLEY);

back($told || $saved ? 'joined' : 'problem');
