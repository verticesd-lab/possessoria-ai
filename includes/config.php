<?php
declare(strict_types=1);

/**
 * Carrega variáveis do .env (simples, sem libs)
 */
$envPath = dirname(__DIR__) . '/.env';

if (!file_exists($envPath)) {
    die('Arquivo .env não encontrado.');
}

$lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

foreach ($lines as $line) {
    if (str_starts_with(trim($line), '#')) continue;

    [$key, $value] = array_map('trim', explode('=', $line, 2));
    $_ENV[$key] = $value;
    putenv("$key=$value");
}

date_default_timezone_set('America/Sao_Paulo');
