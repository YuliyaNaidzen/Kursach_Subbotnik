<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

updateEventStatuses();

$pdo = getDBConnection();

$deleted = isset($_GET['deleted']) ? true : false;

$status_filter = isset($_GET['status']) ? trim($_GET['status']) : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "
    SELECT e.*, u.full_name as organizer_name, 
           COUNT(ep.id) as participants_count
    FROM events e
    LEFT JOIN users u ON e.organizer_id = u.id
    LEFT JOIN event_participants ep ON e.id = ep.event_id
    WHERE 1=1
";

$params = [];

if ($status_filter !== 'all' && in_array($status_filter, ['planned', 'in_progress', 'completed', 'cancelled'], true)) {
    $sql .= " AND e.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $sql .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$sql .= " GROUP BY e.id ORDER BY e.event_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мероприятия - Платформа для организации субботников и общественных мероприятий</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container my-5">
        <h1 class="mb-4">Мероприятия</h1>
        
        <?php if ($deleted): ?>
            <div class="alert alert-success">Мероприятие успешно удалено.</div>
        <?php endif; ?>

        <!-- Фильтры -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-6">
                        <label for="search" class="form-label">Поиск</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               placeholder="Название, описание, место..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label">Статус</label>
                        <select class="form-select" id="status" name="status" onchange="this.form.submit()">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Все</option>
                            <option value="planned" <?php echo $status_filter === 'planned' ? 'selected' : ''; ?>>Запланировано</option>
                            <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>В процессе</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Завершено</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Отменено</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Фильтр</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Список мероприятий -->
        <div class="row">
            <?php if (empty($events)): ?>
                <div class="col-12">
                    <div class="alert alert-info">Мероприятия не найдены</div>
                </div>
            <?php else: ?>
                <?php foreach ($events as $event): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 event-card">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                                <p class="card-text text-muted">
                                    <small>
                                        <i class="bi bi-calendar"></i> <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?><br>
                                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($event['location']); ?><br>
                                        <i class="bi bi-person"></i> Организатор: <?php echo htmlspecialchars($event['organizer_name']); ?><br>
                                        <i class="bi bi-people"></i> Участников: <?php echo $event['participants_count']; ?>
                                        <?php if ($event['max_participants'] > 0): ?>
                                            / <?php echo $event['max_participants']; ?>
                                        <?php endif; ?><br>
                                        <span class="badge bg-<?php 
                                            echo $event['status'] === 'planned' ? 'primary' : 
                                                ($event['status'] === 'in_progress' ? 'warning' : 
                                                ($event['status'] === 'completed' ? 'success' : 'secondary')); 
                                        ?>">
                                            <?php 
                                                echo $event['status'] === 'planned' ? 'Запланировано' : 
                                                    ($event['status'] === 'in_progress' ? 'В процессе' : 
                                                    ($event['status'] === 'completed' ? 'Завершено' : 'Отменено')); 
                                            ?>
                                        </span>
                                    </small>
                                </p>
                                <p class="card-text"><?php echo htmlspecialchars(mb_substr($event['description'], 0, 100)) . '...'; ?></p>
                            </div>
                            <div class="card-footer">
                                <a href="event_detail.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">Подробнее</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function refreshPage() {
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status') || 'all';
            const search = urlParams.get('search') || '';
            
            window.location.href = window.location.pathname + '?status=' + status + (search ? '&search=' + encodeURIComponent(search) : '');
        }
        
        setInterval(function() {
            const activeElement = document.activeElement;
            const isInputActive = activeElement && (activeElement.tagName === 'INPUT' || activeElement.tagName === 'TEXTAREA' || activeElement.tagName === 'SELECT');
            
            if (!isInputActive) {
                refreshPage();
            }
        }, 10000);
        
        let lastFocusTime = Date.now();
        window.addEventListener('focus', function() {
            const timeSinceLastFocus = Date.now() - lastFocusTime;
            if (timeSinceLastFocus > 5000) {
                refreshPage();
            }
            lastFocusTime = Date.now();
        });
    </script>
</body>
</html>

