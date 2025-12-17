<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

updateEventStatuses();

$pdo = getDBConnection();
$user = getCurrentUser();
$user_id = getCurrentUserId();

$stmt = $pdo->prepare("
    SELECT e.*, COUNT(ep.id) as participants_count
    FROM events e
    LEFT JOIN event_participants ep ON e.id = ep.event_id
    WHERE e.organizer_id = ?
    GROUP BY e.id
    ORDER BY e.event_date DESC
");
$stmt->execute([$user_id]);
$my_events = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT e.*, ep.registered_at, u.full_name as organizer_name
    FROM event_participants ep
    JOIN events e ON ep.event_id = e.id
    JOIN users u ON e.organizer_id = u.id
    WHERE ep.user_id = ?
    ORDER BY e.event_date DESC
");
$stmt->execute([$user_id]);
$participated_events = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT er.*, e.title as event_title, e.id as event_id, e.organizer_id
    FROM event_reviews er
    JOIN events e ON er.event_id = e.id
    WHERE er.user_id = ?
    ORDER BY er.created_at DESC
");
$stmt->execute([$user_id]);
$my_reviews = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - Платформа для организации субботников и общественных мероприятий</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container my-5">
        <h1 class="mb-4">Мой профиль</h1>

        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Личная информация</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>ФИО:</strong> <?php echo htmlspecialchars($user['full_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                        <p><strong>Телефон:</strong> <?php echo htmlspecialchars($user['phone'] ?: 'Не указан'); ?></p>
                        <p><strong>Роль:</strong> 
                            <span class="badge bg-<?php 
                                echo $user['role'] === 'admin' ? 'danger' : 
                                    ($user['role'] === 'organizer' ? 'warning' : 'primary'); 
                            ?>">
                                <?php 
                                    echo $user['role'] === 'admin' ? 'Администратор' : 
                                        ($user['role'] === 'organizer' ? 'Организатор' : 'Участник'); 
                                ?>
                            </span>
                        </p>
                        <p><strong>Дата регистрации:</strong> <?php echo date('d.m.Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($my_events)): ?>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Мои мероприятия (организатор)</h5>
                    <span class="badge bg-primary"><?php echo count($my_events); ?></span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Название</th>
                                    <th>Дата</th>
                                    <th>Место</th>
                                    <th>Участников</th>
                                    <th>Статус</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($my_events as $event): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($event['title']); ?></td>
                                        <td><?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($event['location']); ?></td>
                                        <td><?php echo $event['participants_count']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $event['status'] === 'planned' ? 'primary' : 
                                                    ($event['status'] === 'in_progress' ? 'warning' : 'success'); 
                                            ?>">
                                                <?php 
                                                    echo $event['status'] === 'planned' ? 'Запланировано' : 
                                                        ($event['status'] === 'in_progress' ? 'В процессе' : 'Завершено'); 
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="event_detail.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-primary">Просмотр</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Мои записи на мероприятия</h5>
                <span class="badge bg-success"><?php echo count($participated_events); ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($participated_events)): ?>
                    <p class="text-muted">Вы пока не записаны ни на одно мероприятие</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Название</th>
                                    <th>Дата</th>
                                    <th>Место</th>
                                    <th>Организатор</th>
                                    <th>Дата записи</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($participated_events as $event): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($event['title']); ?></td>
                                        <td><?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($event['location']); ?></td>
                                        <td><?php echo htmlspecialchars($event['organizer_name']); ?></td>
                                        <td><?php echo date('d.m.Y H:i', strtotime($event['registered_at'])); ?></td>
                                        <td>
                                            <a href="event_detail.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-primary">Просмотр</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Мои отзывы -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Мои отзывы</h5>
                <span class="badge bg-info"><?php echo count($my_reviews); ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($my_reviews)): ?>
                    <p class="text-muted">Вы пока не оставили ни одного отзыва</p>
                <?php else: ?>
                    <?php foreach ($my_reviews as $review): ?>
                        <div class="mb-4 p-3" style="background: var(--wine-beige); border-radius: 6px; border-left: 4px solid var(--deep-burgundy);">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <strong><a href="event_detail.php?id=<?php echo $review['event_id']; ?>" style="color: var(--deep-burgundy);"><?php echo htmlspecialchars($review['event_title']); ?></a></strong>
                                    <span class="text-muted ms-2"><?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?></span>
                                </div>
                                <div>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?php echo $i <= $review['rating'] ? '-fill' : ''; ?>" style="color: <?php echo $i <= $review['rating'] ? '#ffc107' : '#ccc'; ?>;"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <p class="mb-2"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            
                            <?php if (!empty($review['organizer_reply'])): ?>
                                <div class="mt-3 p-2" style="background: var(--wine-cream); border-radius: 4px; border-left: 3px solid var(--deep-burgundy);">
                                    <strong>Ответ организатора:</strong>
                                    <p class="mb-0 mt-1"><?php echo nl2br(htmlspecialchars($review['organizer_reply'])); ?></p>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0"><small>Организатор еще не ответил на ваш отзыв</small></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

