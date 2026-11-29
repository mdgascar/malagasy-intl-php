<?php

declare(strict_types=1);

/**
 * Fails when tracked code holds an inline comment or any text holds an em dash. Docblocks and
 * tool directives (phpstan, phpcs) stay allowed.
 */

const CODE_FILE = '/\.(php|ts|js)$/';
const TEXT_FILE = '/\.(php|ts|js|md|json|ya?ml|neon|xml)$/';
const SKIPPED = '#(^|/)(Generated|vendor|node_modules|spec|build)/|CHANGELOG\.md$|composer\.lock$|pnpm-lock\.yaml$#';
const LINE_COMMENT = '#^\s*(//|\#(?!\[))(?!\s*(@phpstan-|phpcs:|eslint-|@ts-|GENERATED:))#';
const EM_DASH = "\u{2014}";

exec('git ls-files', $files);
$problems = [];
foreach ($files as $file) {
    if (preg_match(TEXT_FILE, $file) !== 1 || preg_match(SKIPPED, $file) === 1) {
        continue;
    }
    $lines = file($file, \FILE_IGNORE_NEW_LINES);
    foreach ($lines === false ? [] : $lines as $index => $line) {
        $where = $file . ':' . ($index + 1);
        if (str_contains($line, EM_DASH)) {
            $problems[] = $where . ': em dash';
        }
        if (preg_match(CODE_FILE, $file) === 1 && preg_match(LINE_COMMENT, $line) === 1) {
            $problems[] = $where . ': inline comment';
        }
    }
}

if ($problems !== []) {
    fwrite(\STDERR, "Style check failed:\n- " . implode("\n- ", $problems) . "\n");
    exit(1);
}
echo "No inline comments, no em dashes.\n";
