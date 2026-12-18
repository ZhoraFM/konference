<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

requireLogin();
if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

$pdo = getDB();
$user = currentUser();
$userId = (int)$user['id'];

// Обработка отправки отзыва
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_review') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Ошибка проверки безопасности (CSRF).');
        header('Location: cabinet.php');
        exit;
    }

    $checkId = (int)($_POST['check_id'] ?? 0);
    $reviewText = trim((string)($_POST['review_text'] ?? ''));

    if ($checkId <= 0 || $reviewText === '') {
        setFlash('error', 'Текст отзыва не может быть пустым.');
        header('Location: cabinet.php');
        exit;
    }

    // Проверка: заявка принадлежит текущему пользователю и имеет статус "Мероприятие завершено"
    $appStmt = $pdo->prepare(
        'SELECT c.id, cs.status_name, r.id AS review_id
         FROM "check" c
         JOIN check_status cs ON cs.id = c.id_status
         LEFT JOIN review r ON r.check_id = c.id
         WHERE c.id = :check_id AND c.id_user = :user_id
         LIMIT 1'
    );
    $appStmt->execute([
        ':check_id' => $checkId,
        ':user_id' => $userId,
    ]);
    $appRow = $appStmt->fetch();

    if (!$appRow) {
        setFlash('error', 'Заявка не найдена или не принадлежит вам.');
    } elseif ($appRow['status_name'] !== 'Мероприятие завершено') {
        setFlash('error', 'Оставить отзыв можно только после перевода заявки в статус «Мероприятие завершено».');
    } elseif (!empty($appRow['review_id'])) {
        setFlash('error', 'Для этой заявки отзыв уже был оставлен ранее.');
    } else {
        $insRev = $pdo->prepare('INSERT INTO review (review_text, check_id) VALUES (:text, :check_id)');
        $insRev->execute([
            ':text' => $reviewText,
            ':check_id' => $checkId,
        ]);
        setFlash('success', 'Спасибо! Ваш отзыв успешно сохранён.');
    }

    header('Location: cabinet.php');
    exit;
}

// Получение заявок только текущего пользователя
$stmt = $pdo->prepare(
    'SELECT c.id, c.title, c.date, c.time, c.price,
            rt.room_type, pt.payment_type, cs.status_name,
            r.review_text, r.created_at AS review_date
     FROM "check" c
     JOIN room_type rt ON rt.id = c.id_room
     JOIN payment_type pt ON pt.id = c.id_payment
     JOIN check_status cs ON cs.id = c.id_status
     LEFT JOIN review r ON r.check_id = c.id
     WHERE c.id_user = :user_id
     ORDER BY c.date DESC, c.time DESC, c.id DESC'
);
$stmt->execute([':user_id' => $userId]);
$applications = $stmt->fetchAll();

function getStatusBadgeClass(string $status): string
{
    return match ($status) {
        'Новая' => 'status-new',
        'Мероприятие назначено' => 'status-processing',
        'Мероприятие завершено' => 'status-completed',
        default => '',
    };
}

$pageTitle = 'Конференции.РФ — Личный кабинет';
$activePage = 'cabinet';
require_once __DIR__ . '/includes/header.php';
?>

<h1>Личный кабинет</h1>

<div class="slider">
    <div class="slider-track">
        <img class="slide" src="images/slide1.jpg" alt="Слайд 1">
        <img class="slide" src="images/slide2.jpg" alt="Слайд 2" loading="lazy">
        <img class="slide" src="images/slide3.jpg" alt="Слайд 3" loading="lazy">
        <img class="slide" src="images/slide4.jpg" alt="Слайд 4" loading="lazy">
    </div>
    <button class="slider-btn prev" type="button" aria-label="Предыдущий слайд">‹</button>
    <button class="slider-btn next" type="button" aria-label="Следующий слайд">›</button>
</div>

<div class="section-header">
    <h2>Мои заявки</h2>
    <a href="application.php" class="btn small">+ Новая заявка</a>
</div>

<div id="applications-list">
    <?php if (empty($applications)): ?>
        <div class="card">
            <p>У вас пока нет оформленных заявок. <a href="application.php">Создать первую заявку</a>.</p>
        </div>
    <?php else: ?>
        <?php foreach ($applications as $app): ?>
            <div class="card">
                <h3><?= e($app['title']) ?></h3>
                <p><strong>Дата и время начала:</strong> <?= e(formatRuDate($app['date'])) ?> в <?= e($app['time']) ?></p>
                <p><strong>Помещение:</strong> <?= e($app['room_type']) ?> (<?= number_format((int)$app['price'], 0, ',', ' ') ?> ₽)</p>
                <p><strong>Способ оплаты:</strong> <?= e($app['payment_type']) ?></p>
                <p>
                    <strong>Статус:</strong>
                    <span class="status <?= e(getStatusBadgeClass($app['status_name'])) ?>">
                        <?= e($app['status_name']) ?>
                    </span>
                </p>

                <?php if ($app['status_name'] === 'Мероприятие завершено'): ?>
                    <div class="review-block">
                        <?php if (!empty($app['review_text'])): ?>
                            <p class="review-saved"><strong>Ваш отзыв:</strong> <?= e($app['review_text']) ?></p>
                        <?php else: ?>
                            <button class="btn small review-btn" type="button" data-target="review-form-<?= (int)$app['id'] ?>">Оставить отзыв</button>
                            <form id="review-form-<?= (int)$app['id'] ?>" class="review-form hidden" method="POST" action="cabinet.php">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="action" value="add_review">
                                <input type="hidden" name="check_id" value="<?= (int)$app['id'] ?>">
                                <div class="form-group">
                                    <textarea name="review_text" rows="3" placeholder="Поделитесь впечатлениями о мероприятии..." required></textarea>
                                </div>
                                <button type="submit" class="btn small">Отправить отзыв</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
