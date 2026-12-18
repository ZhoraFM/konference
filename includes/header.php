<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'Конференции.РФ';
$activePage = $activePage ?? '';
$user = currentUser();
$flashSuccess = getFlash('success');
$flashError = getFlash('error');
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body data-page="<?= e($activePage) ?>">
    <header>
        <div class="container header-inner">
            <h1><a href="index.php" class="logo-link">Конференции.РФ</a></h1>
            <nav>
                <a href="index.php" class="<?= $activePage === 'index' ? 'active' : '' ?>">Главная</a>
                <?php if (!isLoggedIn()): ?>
                    <a href="register.php" class="<?= $activePage === 'register' ? 'active' : '' ?>">Регистрация</a>
                    <a href="login.php" class="<?= $activePage === 'login' ? 'active' : '' ?>">Вход</a>
                <?php else: ?>
                    <?php if (isAdmin()): ?>
                        <a href="admin.php" class="<?= $activePage === 'admin' ? 'active' : '' ?>">Админ</a>
                    <?php else: ?>
                        <a href="application.php" class="<?= $activePage === 'application' ? 'active' : '' ?>">Заявка</a>
                        <a href="cabinet.php" class="<?= $activePage === 'cabinet' ? 'active' : '' ?>">Кабинет</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-logout">Выход (<?= e($user['login']) ?>)</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <?php if ($flashSuccess !== null): ?>
                <div class="alert alert-success" role="status"><?= e($flashSuccess) ?></div>
            <?php endif; ?>
            <?php if ($flashError !== null): ?>
                <div class="alert alert-error" role="alert"><?= e($flashError) ?></div>
            <?php endif; ?>
