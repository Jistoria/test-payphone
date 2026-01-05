<?php
// config.php

declare(strict_types=1);

/**
 * Carga un archivo .env simple (KEY=VALUE) y lo mete en $_ENV/$_SERVER + getenv().
 * No requiere librerías.
 */
function load_env(string $path): void
{
    if (!file_exists($path)) {
        return; // opcional: si quieres, lanza excepción
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);

        // comentarios y líneas vacías
        if ($line === '' || str_starts_with($line, '#')) continue;

        // KEY=VALUE
        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) continue;

        $key = trim($parts[0]);
        $value = trim($parts[1]);

        // Quita comillas si las pusieron
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }

        // Setea en entorno
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv($key . '=' . $value);
    }
}

/**
 * Obtiene variable del entorno o falla con mensaje claro.
 */
function env_or_fail(string $key): string
{
    $val = getenv($key);
    if ($val === false || trim($val) === '') {
        http_response_code(500);
        die("Falta variable de entorno: {$key}. Revisa tu .env\n");
    }
    return trim($val);
}

/**
 * Token: limpia espacios raros/saltos de línea.
 */
function normalize_token(string $token): string
{
    // Remueve saltos de línea y espacios extra
    $token = str_replace(["\r", "\n", "\t"], '', $token);
    return trim($token);
}

/**
 * Debug seguro: muestra si se cargó (sin revelar token completo).
 */
function debug_env_loaded(): void
{
    $store = getenv("PAYPHONE_STOREID") ?: "";
    $token = getenv("PAYPHONE_TOKEN") ?: "";
    echo "<pre>";
    echo "STOREID: " . ($store ? $store : "(vacío)") . "\n";
    echo "TOKEN LEN: " . strlen($token) . "\n";
    echo "TOKEN PREVIEW: " . ($token ? substr($token, 0, 12) . "..." . substr($token, -6) : "(vacío)") . "\n";
    echo "</pre>";
}
