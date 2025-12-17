<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

updateEventStatuses();

$pdo = getDBConnection();

$stmt = $pdo->query("
    SELECT e.*, u.full_name as organizer_name, 
           COUNT(ep.id) as participants_count
    FROM events e
    LEFT JOIN users u ON e.organizer_id = u.id
    LEFT JOIN event_participants ep ON e.id = ep.event_id
    WHERE e.status = 'planned' AND e.event_date >= NOW()
    GROUP BY e.id
    ORDER BY e.event_date ASC
    LIMIT 6
");
$upcoming_events = $stmt->fetchAll();

$stats = [];
$stats['total_events'] = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['active_events'] = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'planned' AND event_date >= NOW()")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Платформа для организации субботников и общественных мероприятий</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container my-5">
        <section class="hero-section text-center mb-5">
            <h1 class="display-4 fw-bold mb-3">Платформа для организации субботников и общественных мероприятий</h1>
            <p class="lead mb-4">Присоединяйтесь к субботникам, волонтёрским акциям и другим общественным работам!</p>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-primary btn-lg me-2">Регистрация</a>
                <a href="login.php" class="btn btn-outline-primary btn-lg">Вход</a>
            <?php else: ?>
                <a href="events.php" class="btn btn-primary btn-lg me-2">Все мероприятия</a>
                <?php if (isOrganizer()): ?>
                    <a href="create_event.php" class="btn btn-success btn-lg">Создать мероприятие</a>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="stats-section mb-5">
            <div class="row text-center">
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="display-4 text-primary"><?php echo $stats['total_events']; ?></h3>
                            <p class="text-muted">Всего мероприятий</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="display-4 text-success"><?php echo $stats['active_events']; ?></h3>
                            <p class="text-muted">Активных мероприятий</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="display-4 text-info"><?php echo $stats['total_users']; ?></h3>
                            <p class="text-muted">Участников</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="events-section">
            <h2 class="mb-4">Ближайшие мероприятия</h2>
            <div class="row">
                <?php if (empty($upcoming_events)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">Пока нет запланированных мероприятий</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($upcoming_events as $event): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 event-card">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                                    <p class="card-text text-muted">
                                        <small>
                                            <i class="bi bi-calendar"></i> <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?><br>
                                            <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($event['location']); ?><br>
                                            <i class="bi bi-people"></i> Участников: <?php echo $event['participants_count']; ?>
                                            <?php if ($event['max_participants'] > 0): ?>
                                                / <?php echo $event['max_participants']; ?>
                                            <?php endif; ?>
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
            <div class="text-center mt-4">
                <a href="events.php" class="btn btn-outline-primary">Все мероприятия</a>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        setInterval(function() {
            const activeElement = document.activeElement;
            const isInputActive = activeElement && (activeElement.tagName === 'INPUT' || activeElement.tagName === 'TEXTAREA' || activeElement.tagName === 'SELECT');
            
            if (!isInputActive) {
                window.location.reload();
            }
        }, 10000);
        
        let lastFocusTime = Date.now();
        window.addEventListener('focus', function() {
            const timeSinceLastFocus = Date.now() - lastFocusTime;
            if (timeSinceLastFocus > 5000) {
                window.location.reload();
            }
            lastFocusTime = Date.now();
        });
    </script>
</body>
</html>

