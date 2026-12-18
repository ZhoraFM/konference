<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

requireLogin();
if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

$pdo = getDB();
$rooms = $pdo->query('SELECT id, room_type, price_per_event FROM room_type ORDER BY id ASC')->fetchAll();
$payments = $pdo->query('SELECT id, payment_type FROM payment_type ORDER BY id ASC')->fetchAll();

$errors = [];
$old = [
    'title' => '',
    'id_room' => '',
    'id_payment' => '',
    'date' => '',
    'time' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Ошибка проверки безопасности (CSRF). Обновите страницу.';
    } else {
        $title = trim((string)($_POST['title'] ?? ''));
        $idRoom = (int)($_POST['id_room'] ?? 0);
        $idPayment = (int)($_POST['id_payment'] ?? 0);
        $dateInput = trim((string)($_POST['date'] ?? ''));
        $timeInput = trim((string)($_POST['time'] ?? ''));

        $old = [
            'title' => $title,
            'id_room' => (string)$idRoom,
            'id_payment' => (string)$idPayment,
            'date' => $dateInput,
            'time' => $timeInput,
        ];

        if ($title === '' || $idRoom <= 0 || $idPayment <= 0 || $dateInput === '' || $timeInput === '') {
            $errors[] = 'Все поля заявки обязательны для заполнения.';
        }

        // Проверка помещения
        $roomStmt = $pdo->prepare('SELECT id, price_per_event FROM room_type WHERE id = :id');
        $roomStmt->execute([':id' => $idRoom]);
        $roomRow = $roomStmt->fetch();
        if ($idRoom > 0 && !$roomRow) {
            $errors[] = 'Выбрано некорректное помещение.';
        }

        // Проверка способа оплаты
        $payStmt = $pdo->prepare('SELECT id FROM payment_type WHERE id = :id');
        $payStmt->execute([':id' => $idPayment]);
        if ($idPayment > 0 && !$payStmt->fetch()) {
            $errors[] = 'Выбран некорректный способ оплаты.';
        }

        // Проверка даты (формат ДД.ММ.ГГГГ и не в прошлом)
        $isoDate = parseRuDateToIso($dateInput);
        if ($dateInput !== '' && $isoDate === null) {
            $errors[] = 'Некорректная дата. Укажите существующую дату в формате ДД.ММ.ГГГГ.';
        } elseif ($isoDate !== null) {
            $todayIso = (new DateTime('today'))->format('Y-m-d');
            if ($isoDate < $todayIso) {
                $errors[] = 'Дата мероприятия не может быть в прошлом.';
            }
        }

        // Проверка времени начала (формат ЧЧ:ММ)
        if ($timeInput !== '' && !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $timeInput)) {
            $errors[] = 'Некорректное время начала. Укажите время в формате ЧЧ:ММ.';
        }

        if (empty($errors) && $roomRow && $isoDate !== null) {
            $user = currentUser();
            $insertStmt = $pdo->prepare(
                'INSERT INTO "check" (title, id_user, id_room, date, time, price, id_payment, id_status)
                 VALUES (:title, :id_user, :id_room, :date, :time, :price, :id_payment, 1)'
            );
            $insertStmt->execute([
                ':title' => $title,
                ':id_user' => (int)$user['id'],
                ':id_room' => $idRoom,
                ':date' => $isoDate,
                ':time' => $timeInput,
                ':price' => (int)$roomRow['price_per_event'],
                ':id_payment' => $idPayment,
            ]);

            setFlash('success', 'Заявка успешно создана и получила статус «Новая»!');
            header('Location: cabinet.php');
            exit;
        }
    }
}

$pageTitle = 'Конференции.РФ — Заявка';
$activePage = 'application';
require_once __DIR__ . '/includes/header.php';
?>

<h1>Оформление заявки</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form id="application-form" class="card" method="POST" action="application.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

    <div class="form-group">
        <label for="title">Название мероприятия</label>
        <input type="text" id="title" name="title" value="<?= e($old['title']) ?>" required placeholder="Например: Конференция по веб-технологиям">
    </div>

    <div class="form-group">
        <label for="id_room">Помещение</label>
        <select id="id_room" name="id_room" required>
            <option value="">Выберите помещение</option>
            <?php foreach ($rooms as $r): ?>
                <option value="<?= (int)$r['id'] ?>" <?= $old['id_room'] === (string)$r['id'] ? 'selected' : '' ?>>
                    <?= e($r['room_type']) ?> (<?= number_format((int)$r['price_per_event'], 0, ',', ' ') ?> ₽)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="date">Дата мероприятия</label>
        <input
            type="text"
            id="date"
            name="date"
            value="<?= e($old['date']) ?>"
            required
            pattern="\d{2}\.\d{2}\.\d{4}"
            placeholder="ДД.ММ.ГГГГ"
            title="Дата в формате ДД.ММ.ГГГГ">
    </div>

    <div class="form-group">
        <label for="time">Время начала конференции</label>
        <input
            type="time"
            id="time"
            name="time"
            value="<?= e($old['time']) ?>"
            required>
    </div>

    <div class="form-group">
        <label for="id_payment">Способ оплаты</label>
        <select id="id_payment" name="id_payment" required>
            <option value="">Выберите способ оплаты</option>
            <?php foreach ($payments as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= $old['id_payment'] === (string)$p['id'] ? 'selected' : '' ?>>
                    <?= e($p['payment_type']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit">Отправить заявку</button>
    <div class="error" id="application-client-error"></div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
