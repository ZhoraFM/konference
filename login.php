<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin.php' : 'cabinet.php'));
    exit;
}

$errorMsg = '';
$oldLogin = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Ошибка проверки безопасности (CSRF). Обновите страницу.';
    } else {
        $login = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $oldLogin = $login;

        if ($login === '' || $password === '') {
            $errorMsg = 'Введите логин и пароль.';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare(
                'SELECT u.id, u.login, u.password, u.first_name, u.last_name, u.otchestvo, r.role_name
                 FROM user u
                 JOIN role r ON r.id = u.id_role
                 WHERE u.login = :login
                 LIMIT 1'
            );
            $stmt->execute([':login' => $login]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$user['id'],
                    'login' => $user['login'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'otchestvo' => $user['otchestvo'],
                    'role_name' => $user['role_name'],
                ];

                setFlash('success', 'Добро пожаловать, ' . $user['first_name'] . '!');
                if ($user['role_name'] === 'admin') {
                    header('Location: admin.php');
                } else {
                    header('Location: cabinet.php');
                }
                exit;
            } else {
                $errorMsg = 'Неверный логин или пароль. Проверьте введённые данные и повторите попытку.';
            }
        }
    }
}

$pageTitle = 'Конференции.РФ — Вход';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<h1>Вход</h1>

<?php if ($errorMsg !== ''): ?>
    <div class="alert alert-error"><?= e($errorMsg) ?></div>
<?php endif; ?>

<form id="login-form" class="card" method="POST" action="login.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

    <div class="form-group">
        <label for="login">Логин</label>
        <input type="text" id="login" name="login" value="<?= e($oldLogin) ?>" required>
    </div>

    <div class="form-group">
        <label for="password">Пароль</label>
        <input type="password" id="password" name="password" required>
    </div>

    <button type="submit">Войти</button>
    <div class="error" id="login-error"></div>
</form>

<p><a href="register.php">Еще не зарегистрированы? Регистрация</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
