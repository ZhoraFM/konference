<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin.php' : 'cabinet.php'));
    exit;
}

$errors = [];
$old = [
    'login' => '',
    'fullName' => '',
    'phone' => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Ошибка проверки безопасности (CSRF). Обновите страницу и повторите попытку.';
    } else {
        $login = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $fullName = trim((string)($_POST['fullName'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));

        $old = [
            'login' => $login,
            'fullName' => $fullName,
            'phone' => $phone,
            'email' => $email,
        ];

        // Проверка обязательности всех полей
        if ($login === '' || $password === '' || $fullName === '' || $phone === '' || $email === '') {
            $errors[] = 'Все поля обязательны для заполнения.';
        }

        // Логин: латинские буквы и цифры, не менее 6 символов
        if ($login !== '' && !preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}$/', $login)) {
            $errors[] = 'Логин должен содержать только латинские буквы и цифры (минимум 1 букву и 1 цифру) и быть длиной не менее 6 символов.';
        }

        // Пароль: не менее 8 символов
        if ($password !== '' && mb_strlen($password) < 8) {
            $errors[] = 'Пароль должен содержать не менее 8 символов.';
        }

        // ФИО: минимум Фамилия и Имя
        $fioParts = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY);
        if ($fullName !== '' && count($fioParts) < 2) {
            $errors[] = 'Укажите фамилию и имя (при наличии — отчество) через пробел.';
        }

        // E-mail
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Укажите корректный адрес электронной почты.';
        }

        // Проверка уникальности логина
        if (empty($errors)) {
            $pdo = getDB();
            $checkStmt = $pdo->prepare('SELECT id FROM user WHERE LOWER(login) = LOWER(:login) LIMIT 1');
            $checkStmt->execute([':login' => $login]);
            if ($checkStmt->fetch()) {
                $errors[] = 'Пользователь с таким логином уже зарегистрирован. Выберите другой логин.';
            }
        }

        if (empty($errors)) {
            $lastName = $fioParts[0];
            $firstName = $fioParts[1];
            $otchestvo = isset($fioParts[2]) ? implode(' ', array_slice($fioParts, 2)) : null;

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $insertStmt = $pdo->prepare(
                'INSERT INTO user (login, password, first_name, last_name, otchestvo, phone, email, id_role)
                 VALUES (:login, :password, :first_name, :last_name, :otchestvo, :phone, :email, 1)'
            );
            $insertStmt->execute([
                ':login' => $login,
                ':password' => $hash,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':otchestvo' => $otchestvo,
                ':phone' => $phone,
                ':email' => $email,
            ]);

            setFlash('success', 'Регистрация успешно завершена! Теперь вы можете войти в систему.');
            header('Location: login.php');
            exit;
        }
    }
}

$pageTitle = 'Конференции.РФ — Регистрация';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<h1>Регистрация</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form id="register-form" class="card" method="POST" action="register.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

    <div class="form-group">
        <label for="login">Логин</label>
        <input
            type="text"
            id="login"
            name="login"
            value="<?= e($old['login']) ?>"
            required
            minlength="6"
            pattern="(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}"
            title="Не менее 6 символов: латинские буквы и цифры"
            placeholder="Например: user2026">
    </div>

    <div class="form-group">
        <label for="password">Пароль</label>
        <input
            type="password"
            id="password"
            name="password"
            required
            minlength="8"
            title="Не менее 8 символов"
            placeholder="Минимум 8 символов">
    </div>

    <div class="form-group">
        <label for="fullName">ФИО</label>
        <input
            type="text"
            id="fullName"
            name="fullName"
            value="<?= e($old['fullName']) ?>"
            required
            placeholder="Иванов Иван Иванович">
    </div>

    <div class="form-group">
        <label for="phone">Телефон</label>
        <input
            type="tel"
            id="phone"
            name="phone"
            value="<?= e($old['phone']) ?>"
            required
            placeholder="+7 (999) 123-45-67">
    </div>

    <div class="form-group">
        <label for="email">E-mail</label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= e($old['email']) ?>"
            required
            placeholder="user@example.ru">
    </div>

    <button type="submit">Зарегистрироваться</button>
    <div class="error" id="register-client-error"></div>
</form>

<p>Уже есть аккаунт? <a href="login.php">Войти</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
