<?php
declare(strict_types=1);

/**
 * Token-based PHP minifier.
 * Usage: php .github/scripts/minify_php.php input.php > output.php
 *
 * PHP strings, heredoc/nowdoc and inline HTML are preserved by token_get_all().
 */

if ($argc < 2 || !is_file($argv[1]) || !is_readable($argv[1])) {
    fwrite(STDERR, "Usage: php minify_php.php <file.php>\n");
    exit(1);
}

$source = file_get_contents($argv[1]);
if ($source === false) {
    fwrite(STDERR, "Unable to read input file.\n");
    exit(1);
}

$output = '';
$needsSpace = static function () use (&$output): void {
    if ($output !== '' && !preg_match('/\\s$/', $output)) {
        $output .= ' ';
    }
};

foreach (token_get_all($source) as $token) {
    if (!is_array($token)) {
        $output .= $token;
        continue;
    }

    [$id, $text] = $token;

    if ($id === T_WHITESPACE || $id === T_COMMENT || $id === T_DOC_COMMENT) {
        $needsSpace();
        continue;
    }

    if ($id === T_OPEN_TAG) {
        $output .= str_starts_with($text, '<?php') ? '<?php ' : $text;
        continue;
    }

    $output .= $text;
}

echo $output;
