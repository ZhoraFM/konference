<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . '/config/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function isAdmin(): bool
{
    return isLoggedIn() && (($_SESSION['user']['role_name'] ?? '') === 'admin');
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Для доступа к разделу необходимо войти в систему.');
        header('Location: login.php');
        exit;
    }
}

function requireAdmin(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Для доступа к панели администратора выполните вход.');
        header('Location: login.php');
        exit;
    }
    if (!isAdmin()) {
        setFlash('error', 'Доступ запрещён: требуются права администратора.');
        header('Location: cabinet.php');
        exit;
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

function getFlash(string $type): ?string
{
    if (!isset($_SESSION['flash'][$type])) {
        return null;
    }
    $msg = $_SESSION['flash'][$type];
    unset($_SESSION['flash'][$type]);
    return $msg;
}

function formatRuDate(string $isoDate): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $isoDate);
    return $dt ? $dt->format('d.m.Y') : $isoDate;
}

function parseRuDateToIso(string $ruDate): ?string
{
    $ruDate = trim($ruDate);
    if (!preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $ruDate, $m)) {
        return null;
    }
    $day = (int)$m[1];
    $month = (int)$m[2];
    $year = (int)$m[3];
    if (!checkdate($month, $day, $year)) {
        return null;
    }
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}
