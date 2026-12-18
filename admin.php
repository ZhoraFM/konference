<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

requireAdmin();

$pdo = getDB();
$statuses = $pdo->query('SELECT id, status_name FROM check_status ORDER BY id ASC')->fetchAll();

// Изменение статуса заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Ошибка проверки безопасности (CSRF).');
    } else {
        $checkId = (int)($_POST['check_id'] ?? 0);
        $newStatusId = (int)($_POST['id_status'] ?? 0);

        $stCheck = $pdo->prepare('SELECT id, status_name FROM check_status WHERE id = :id');
        $stCheck->execute([':id' => $newStatusId]);
        $statusRow = $stCheck->fetch();

        if ($checkId > 0 && $statusRow) {
            $upd = $pdo->prepare('UPDATE "check" SET id_status = :status_id WHERE id = :id');
            $upd->execute([
                ':status_id' => $newStatusId,
                ':id' => $checkId,
            ]);
            setFlash('success', 'Статус заявки №' . $checkId . ' изменён на «' . $statusRow['status_name'] . '».');
        } else {
            setFlash('error', 'Некорректные параметры при обновлении статуса.');
        }
    }

    // Сохранение текущих фильтров после POST
    $redirectQuery = http_build_query([
        'search' => $_POST['return_search'] ?? '',
        'status' => $_POST['return_status'] ?? 'all',
        'sort' => $_POST['return_sort'] ?? 'date-desc',
        'page' => $_POST['return_page'] ?? 1,
    ]);
    header('Location: admin.php?' . $redirectQuery);
    exit;
}

// Параметры фильтрации, поиска, сортировки и пагинации
$search = trim((string)($_GET['search'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? 'all'));
$sort = trim((string)($_GET['sort'] ?? 'date-desc'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 4;

$whereClauses = [];
$params = [];

if ($search !== '') {
    $whereClauses[] = "(LOWER(c.title) LIKE LOWER(:search) OR LOWER(u.last_name || ' ' || u.first_name) LIKE LOWER(:search) OR LOWER(u.login) LIKE LOWER(:search))";
    $params[':search'] = '%' . $search . '%';
}

if ($statusFilter !== '' && $statusFilter !== 'all') {
    $whereClauses[] = 'cs.status_name = :status_name';
    $params[':status_name'] = $statusFilter;
}

$whereSql = !empty($whereClauses) ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

$orderSql = match ($sort) {
    'date-asc' => 'ORDER BY c.date ASC, c.time ASC, c.id ASC',
    'status' => 'ORDER BY cs.id ASC, c.date DESC, c.time DESC',
    default => 'ORDER BY c.date DESC, c.time DESC, c.id DESC',
};

// Общее количество записей для пагинации
$countSql = 'SELECT COUNT(*)
             FROM "check" c
             JOIN user u ON u.id = c.id_user
             JOIN check_status cs ON cs.id = c.id_status ' . $whereSql;
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalItems / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Выборка текущей страницы заявок
$dataSql = 'SELECT c.id, c.title, c.date, c.time, c.price, c.id_status,
                   rt.room_type, pt.payment_type, cs.status_name,
                   u.login AS user_login, u.first_name, u.last_name, u.otchestvo, u.phone,
                   r.review_text
            FROM "check" c
            JOIN user u ON u.id = c.id_user
            JOIN room_type rt ON rt.id = c.id_room
            JOIN payment_type pt ON pt.id = c.id_payment
            JOIN check_status cs ON cs.id = c.id_status
            LEFT JOIN review r ON r.check_id = c.id '
            . $whereSql . ' ' . $orderSql . ' LIMIT :limit OFFSET :offset';

$dataStmt = $pdo->prepare($dataSql);
foreach ($params as $key => $val) {
    $dataStmt->bindValue($key, $val, PDO::PARAM_STR);
}
$dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$dataStmt->execute();
$applications = $dataStmt->fetchAll();

function getAdminStatusClass(string $status): string
{
    return match ($status) {
        'Новая' => 'status-new',
        'Мероприятие назначено' => 'status-processing',
        'Мероприятие завершено' => 'status-completed',
        default => '',
    };
}

$pageTitle = 'Конференции.РФ — Админ-панель';
$activePage = 'admin';
require_once __DIR__ . '/includes/header.php';
?>

<h1>Панель администратора</h1>

<form class="card" method="GET" action="admin.php" id="admin-filter-form">
    <div class="form-group">
        <label for="admin-search">Поиск по названию, ФИО или логину</label>
        <input type="text" id="admin-search" name="search" value="<?= e($search) ?>" placeholder="Введите запрос...">
    </div>
    <div class="form-group">
        <label for="admin-status">Фильтр по статусу</label>
        <select id="admin-status" name="status">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Все статусы</option>
            <?php foreach ($statuses as $st): ?>
                <option value="<?= e($st['status_name']) ?>" <?= $statusFilter === $st['status_name'] ? 'selected' : '' ?>>
                    <?= e($st['status_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="admin-sort">Сортировка</label>
        <select id="admin-sort" name="sort">
            <option value="date-desc" <?= $sort === 'date-desc' ? 'selected' : '' ?>>Дата: сначала новые</option>
            <option value="date-asc" <?= $sort === 'date-asc' ? 'selected' : '' ?>>Дата: сначала старые</option>
            <option value="status" <?= $sort === 'status' ? 'selected' : '' ?>>По статусу</option>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn small">Применить</button>
        <a href="admin.php" class="btn small btn-secondary">Сбросить</a>
    </div>
</form>

<p class="muted">Найдено заявок: <?= $totalItems ?></p>

<div id="admin-list">
    <?php if (empty($applications)): ?>
        <div class="card">
            <p>По заданным параметрам заявок не найдено.</p>
        </div>
    <?php else: ?>
        <?php foreach ($applications as $app): ?>
            <?php
            $fio = trim($app['last_name'] . ' ' . $app['first_name'] . ' ' . ($app['otchestvo'] ?? ''));
            ?>
            <div class="card">
                <h3>#<?= (int)$app['id'] ?> — <?= e($app['title']) ?></h3>
                <p><strong>Заявитель:</strong> <?= e($fio) ?> (<?= e($app['user_login']) ?>, <?= e($app['phone']) ?>)</p>
                <p><strong>Дата и время:</strong> <?= e(formatRuDate($app['date'])) ?> в <?= e($app['time']) ?></p>
                <p><strong>Помещение:</strong> <?= e($app['room_type']) ?> (<?= number_format((int)$app['price'], 0, ',', ' ') ?> ₽)</p>
                <p><strong>Оплата:</strong> <?= e($app['payment_type']) ?></p>
                <p>
                    <strong>Текущий статус:</strong>
                    <span class="status <?= e(getAdminStatusClass($app['status_name'])) ?>">
                        <?= e($app['status_name']) ?>
                    </span>
                </p>

                <?php if (!empty($app['review_text'])): ?>
                    <p class="review-saved"><strong>Отзыв клиента:</strong> <?= e($app['review_text']) ?></p>
                <?php endif; ?>

                <form method="POST" action="admin.php" class="status-update-form">
                    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="check_id" value="<?= (int)$app['id'] ?>">
                    <input type="hidden" name="return_search" value="<?= e($search) ?>">
                    <input type="hidden" name="return_status" value="<?= e($statusFilter) ?>">
                    <input type="hidden" name="return_sort" value="<?= e($sort) ?>">
                    <input type="hidden" name="return_page" value="<?= (int)$page ?>">

                    <label for="status-select-<?= (int)$app['id'] ?>">Изменить статус:</label>
                    <div class="status-controls">
                        <select id="status-select-<?= (int)$app['id'] ?>" name="id_status" class="status-select">
                            <?php foreach ($statuses as $st): ?>
                                <option value="<?= (int)$st['id'] ?>" <?= (int)$st['id'] === (int)$app['id_status'] ? 'selected' : '' ?>>
                                    <?= e($st['status_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn small">Сохранить</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if ($totalPages > 1): ?>
    <div id="pagination" class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php
            $pageUrl = 'admin.php?' . http_build_query([
                'search' => $search,
                'status' => $statusFilter,
                'sort' => $sort,
                'page' => $i,
            ]);
            ?>
            <a href="<?= e($pageUrl) ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
