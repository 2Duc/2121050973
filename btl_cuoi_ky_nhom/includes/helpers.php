<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sanitize(string $value): string
{
    return trim(strip_tags($value));
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function app_url(string $path = ''): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $marker = '/btl_cuoi_ky_nhom/';
    $position = strpos($scriptName, $marker);

    if ($position !== false) {
        $basePath = substr($scriptName, 0, $position + strlen($marker));
    } else {
        if (preg_match('#^(.*?)/(?:auth|dashboard|projects|tasks|notifications|statistics)(?:/|$)#', $scriptName, $matches) === 1) {
            $basePath = ($matches[1] === '' ? '' : rtrim($matches[1], '/')) . '/';
        } else {
            $basePath = '/';
        }
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . $basePath . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}
