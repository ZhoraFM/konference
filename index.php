<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$pdo = getDB();
$rooms = $pdo->query('SELECT * FROM room_type ORDER BY id ASC')->fetchAll();
$reviews = $pdo->query(
    'SELECT r.review_text, r.created_at, c.title, c.date, rt.room_type, u.first_name, u.last_name
     FROM review r
     JOIN "check" c ON c.id = r.check_id
     JOIN room_type rt ON rt.id = c.id_room
     JOIN user u ON u.id = c.id_user
     ORDER BY r.id DESC
     LIMIT 5'
)->fetchAll();

$pageTitle = 'Конференции.РФ — Главная';
$activePage = 'index';
require_once __DIR__ . '/includes/header.php';
?>

<h1>Добро пожаловать!</h1>
<p>Информационная система «Конференции.РФ» помогает оформить заявку на мероприятие, отслеживать статус и оставлять отзывы.</p>

<div class="slider">
    <div class="slider-track">
        <img class="slide" src="images/slide1.jpg" alt="Слайд 1 — Аудитория">
        <img class="slide" src="images/slide2.jpg" alt="Слайд 2 — Коворкинг" loading="lazy">
        <img class="slide" src="images/slide3.jpg" alt="Слайд 3 — Кинозал" loading="lazy">
        <img class="slide" src="images/slide4.jpg" alt="Слайд 4 — Конференц-пространство" loading="lazy">
    </div>
    <button class="slider-btn prev" type="button" aria-label="Предыдущий слайд">‹</button>
    <button class="slider-btn next" type="button" aria-label="Следующий слайд">›</button>
</div>

<div class="cta-row">
    <?php if (!isLoggedIn()): ?>
        <a href="register.php" class="btn">Зарегистрироваться</a>
        <a href="login.php" class="btn btn-secondary">Войти в систему</a>
    <?php elseif (isAdmin()): ?>
        <a href="admin.php" class="btn">Перейти в панель администратора</a>
    <?php else: ?>
        <a href="application.php" class="btn">Оформить заявку</a>
        <a href="cabinet.php" class="btn btn-secondary">Мои заявки</a>
    <?php endif; ?>
</div>

<h2>Доступные помещения</h2>
<?php foreach ($rooms as $room): ?>
    <div class="card">
        <h3><?= e($room['room_type']) ?></h3>
        <p><?= e($room['description']) ?></p>
        <p><strong>Стоимость:</strong> <?= number_format((int)$room['price_per_event'], 0, ',', ' ') ?> ₽</p>
    </div>
<?php endforeach; ?>

<?php if (!empty($reviews)): ?>
    <h2>Отзывы участников</h2>
    <?php foreach ($reviews as $rev): ?>
        <div class="card">
            <h3><?= e($rev['title']) ?> (<?= e($rev['room_type']) ?>)</h3>
            <p><?= e($rev['review_text']) ?></p>
            <p class="muted">Автор: <?= e($rev['last_name'] . ' ' . mb_substr($rev['first_name'], 0, 1) . '.') ?> • Дата мероприятия: <?= e(formatRuDate($rev['date'])) ?></p>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
