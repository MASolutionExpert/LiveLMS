<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

// Inspect PHP tokens so comments documenting the old behavior remain valid.
$root = dirname(__DIR__, 2).'/src/CoreBundle/State';
$violations = 0;
$count = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
    if ('php' !== $file->getExtension()) {
        continue;
    }
    ++$count;
    $previous = null;
    foreach (PhpToken::tokenize(file_get_contents($file->getPathname()), TOKEN_PARSE) as $token) {
        if ($token->isIgnorable()) {
            continue;
        }
        if ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED])
            && preg_match('/^api_/i', ltrim($token->text, '\\'))
            && !$previous?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON])
        ) {
            ++$violations;
            fprintf(STDERR, "%s:%d %s\n", $file->getPathname(), $token->line, $token->text);
        }
        $previous = $token;
    }
}
printf("%d state files, %d direct legacy API references\n", $count, $violations);
exit($count > 0 && 0 === $violations ? 0 : 1);
