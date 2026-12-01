<?php
/** Loads local .env settings. The .env file must remain private and untracked. */
function loadProjectEnv(string $path): void
{
    if (!is_file($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . trim($value));
            $_ENV[$key] = trim($value);
        }
    }
}
loadProjectEnv(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');
