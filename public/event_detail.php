<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

updateEventStatuses();

$pdo = getDBConnection();
$event_id = intval($_GET['id'] ?? 0);

if (!$event_id) {
    header('Location: events.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT e.*, u.full_name as organizer_name, u.email as organizer_email,
           COUNT(ep.id) as participants_count
    FROM events e
    LEFT JOIN users u ON e.organizer_id = u.id
    LEFT JOIN event_participants ep ON e.id = ep.event_id
    WHERE e.id = ?
    GROUP BY e.id
");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: events.php');
    exit;
}

$is_participant = false;
$is_organizer = false;
$is_admin = false;
$user_id = null;
$user = null;
if (isLoggedIn()) {
    $user_id = getCurrentUserId();
    $user = getCurrentUser();
    $is_admin = ($user && $user['role'] === 'admin');
    $is_organizer = ($event['organizer_id'] == $user_id) || $is_admin;
    
    $stmt = $pdo->prepare("SELECT id FROM event_participants WHERE event_id = ? AND user_id = ?");
    $stmt->execute([$event_id, $user_id]);
    $is_participant = $stmt->fetch() !== false;
}

$stmt = $pdo->prepare("
    SELECT ep.*, u.full_name, u.email
    FROM event_participants ep
    JOIN users u ON ep.user_id = u.id
    WHERE ep.event_id = ?
    ORDER BY ep.registered_at DESC
");
$stmt->execute([$event_id]);
$participants = $stmt->fetchAll();

$user_review = null;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT * FROM event_reviews WHERE event_id = ? AND user_id = ?");
    $stmt->execute([$event_id, $user_id]);
    $user_review = $stmt->fetch();
}

$reviews = [];
if ($is_organizer || $is_admin) {
    $stmt = $pdo->prepare("
        SELECT er.*, u.full_name as reviewer_name, u.email as reviewer_email
        FROM event_reviews er
        JOIN users u ON er.user_id = u.id
        WHERE er.event_id = ?
        ORDER BY er.created_at DESC
    ");
    $stmt->execute([$event_id]);
    $reviews = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'register' && !$is_participant && !$is_organizer && !$is_admin) {
        if ($event['max_participants'] > 0 && $event['participants_count'] >= $event['max_participants']) {
            $error = 'Достигнут лимит участников';
        } else {
            $stmt = $pdo->prepare("INSERT INTO event_participants (event_id, user_id) VALUES (?, ?)");
            if ($stmt->execute([$event_id, $user_id])) {
                header('Location: event_detail.php?id=' . $event_id);
                exit;
            }
        }
    } elseif ($action === 'unregister' && $is_participant) {
        if ($event['status'] === 'planned') {
            $stmt = $pdo->prepare("DELETE FROM event_participants WHERE event_id = ? AND user_id = ?");
            $stmt->execute([$event_id, $user_id]);
            header('Location: event_detail.php?id=' . $event_id);
            exit;
        } else {
            $error = 'Нельзя отменить участие в мероприятии, которое уже началось или завершилось';
        }
    } elseif ($action === 'add_review' && $is_participant && !$user_review) {
        if ($event['status'] === 'completed') {
            $rating = intval($_POST['rating'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');
            
            if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
                $stmt = $pdo->prepare("INSERT INTO event_reviews (event_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$event_id, $user_id, $rating, $comment])) {
                    header('Location: event_detail.php?id=' . $event_id);
                    exit;
                } else {
                    $error = 'Ошибка при добавлении отзыва';
                }
            } else {
                $error = 'Заполните все поля отзыва';
            }
        } else {
            $error = 'Отзывы можно оставлять только на завершенные мероприятия';
        }
    } elseif ($action === 'reply_review' && ($is_organizer || $is_admin)) {
        $review_id = intval($_POST['review_id'] ?? 0);
        $reply = trim($_POST['reply'] ?? '');
        
        if ($review_id > 0 && !empty($reply)) {
            $stmt = $pdo->prepare("SELECT id FROM event_reviews WHERE id = ? AND event_id = ?");
            $stmt->execute([$review_id, $event_id]);
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE event_reviews SET organizer_reply = ? WHERE id = ?");
                if ($stmt->execute([$reply, $review_id])) {
                    header('Location: event_detail.php?id=' . $event_id);
                    exit;
                } else {
                    $error = 'Ошибка при добавлении ответа';
                }
            } else {
                $error = 'Отзыв не найден';
            }
        } else {
            $error = 'Заполните поле ответа';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - Платформа для организации субботников и общественных мероприятий</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container my-5">
        <?php if (isset($error) && $error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="event-detail">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <h1><?php echo htmlspecialchars($event['title']); ?></h1>
                <span class="badge bg-<?php 
                    echo $event['status'] === 'planned' ? 'primary' : 
                        ($event['status'] === 'in_progress' ? 'warning' : 
                        ($event['status'] === 'completed' ? 'success' : 'secondary')); 
                ?> fs-6">
                    <?php 
                        echo $event['status'] === 'planned' ? 'Запланировано' : 
                            ($event['status'] === 'in_progress' ? 'В процессе' : 
                            ($event['status'] === 'completed' ? 'Завершено' : 'Отменено')); 
                    ?>
                </span>
            </div>

            <div class="event-info-item">
                <strong><i class="bi bi-calendar"></i> Дата и время начала:</strong>
                <?php echo date('d.m.Y H:i', strtotime($event['event_date'])); ?>
            </div>

            <?php if (!empty($event['duration_minutes']) && $event['duration_minutes'] > 0): 
                $duration_hours = floor($event['duration_minutes'] / 60);
                $duration_mins = $event['duration_minutes'] % 60;
                $end_time = date('d.m.Y H:i', strtotime($event['event_date'] . ' + ' . $event['duration_minutes'] . ' minutes'));
            ?>
                <div class="event-info-item">
                    <strong><i class="bi bi-clock"></i> Длительность:</strong>
                    <?php 
                        if ($duration_hours > 0 && $duration_mins > 0) {
                            echo $duration_hours . ' ч. ' . $duration_mins . ' мин.';
                        } elseif ($duration_hours > 0) {
                            echo $duration_hours . ' ч.';
                        } else {
                            echo $duration_mins . ' мин.';
                        }
                    ?>
                </div>
                <div class="event-info-item">
                    <strong><i class="bi bi-calendar-check"></i> Дата и время окончания:</strong>
                    <?php echo $end_time; ?>
                </div>
            <?php endif; ?>

            <div class="event-info-item">
                <strong><i class="bi bi-geo-alt"></i> Место проведения:</strong>
                <?php echo htmlspecialchars($event['location']); ?>
            </div>

            <div class="event-info-item">
                <strong><i class="bi bi-person"></i> Организатор:</strong>
                <?php echo htmlspecialchars($event['organizer_name']); ?>
            </div>

            <div class="event-info-item">
                <strong><i class="bi bi-people"></i> Участников:</strong>
                <?php echo $event['participants_count']; ?>
                <?php if ($event['max_participants'] > 0): ?>
                    / <?php echo $event['max_participants']; ?>
                <?php endif; ?>
            </div>

            <div class="event-info-item">
                <strong>Описание:</strong>
                <p class="mt-2"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
            </div>

            <?php if (isLoggedIn()): ?>
                <div class="mt-4">
                    <?php if ($is_organizer || $is_admin): ?>
                        <a href="edit_event.php?id=<?php echo $event_id; ?>" class="btn btn-warning me-2">
                            <i class="bi bi-pencil"></i> Редактировать
                        </a>
                        <?php if ($is_admin): ?>
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                <i class="bi bi-trash"></i> Удалить мероприятие
                            </button>
                        <?php endif; ?>
                    <?php elseif ($is_participant): ?>
                        <?php if ($event['status'] === 'planned'): ?>
                            <form method="POST" action="" class="d-inline">
                                <input type="hidden" name="action" value="unregister">
                                <button type="submit" class="btn btn-danger">Отменить участие</button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle"></i> 
                                Вы не можете отменить участие, так как мероприятие уже началось или завершено.
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if (!$is_admin && $event['status'] === 'planned' && ($event['max_participants'] == 0 || $event['participants_count'] < $event['max_participants'])): ?>
                            <form method="POST" action="" class="d-inline">
                                <input type="hidden" name="action" value="register">
                                <button type="submit" class="btn btn-success">Записаться на мероприятие</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="mt-4">
                    <a href="login.php" class="btn btn-primary">Войдите, чтобы записаться</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Список участников -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Участники (<?php echo count($participants); ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($participants)): ?>
                    <p class="text-muted">Пока нет зарегистрированных участников</p>
                <?php else: ?>
                    <div class="participants-list">
                        <?php foreach ($participants as $participant): ?>
                            <div class="participant-item">
                                <div>
                                    <strong><?php echo htmlspecialchars($participant['full_name']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($participant['email']); ?></small>
                                </div>
                                <small class="text-muted">
                                    <?php echo date('d.m.Y H:i', strtotime($participant['registered_at'])); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Отзывы (только для администраторов и организаторов) -->
        <?php if ($is_organizer || $is_admin): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Отзывы о мероприятии (<?php echo count($reviews); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($reviews)): ?>
                        <p class="text-muted">Пока нет отзывов на это мероприятие</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                            <div class="mb-4 p-3" style="background: var(--wine-beige); border-radius: 6px; border-left: 4px solid var(--deep-burgundy);">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <strong><?php echo htmlspecialchars($review['reviewer_name']); ?></strong>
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
                                    <form method="POST" action="" class="mt-2">
                                        <input type="hidden" name="action" value="reply_review">
                                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                        <div class="input-group">
                                            <textarea class="form-control" name="reply" rows="2" placeholder="Ответить на отзыв..." required></textarea>
                                            <button type="submit" class="btn btn-primary">Ответить</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Форма добавления отзыва (только для участников завершенных мероприятий) -->
        <?php if (isLoggedIn() && $is_participant && $event['status'] === 'completed' && !$user_review): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Оставить отзыв</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="add_review">
                        <div class="mb-3">
                            <label class="form-label">Оценка *</label>
                            <div>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="rating" id="rating<?php echo $i; ?>" value="<?php echo $i; ?>" required>
                                        <label class="form-check-label" for="rating<?php echo $i; ?>">
                                            <?php for ($j = 1; $j <= $i; $j++): ?>
                                                <i class="bi bi-star-fill" style="color: #ffc107;"></i>
                                            <?php endfor; ?>
                                        </label>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="comment" class="form-label">Комментарий *</label>
                            <textarea class="form-control" id="comment" name="comment" rows="4" required placeholder="Опишите ваши впечатления от мероприятия..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Отправить отзыв</button>
                    </form>
                </div>
            </div>
        <?php elseif (isLoggedIn() && $user_review): ?>
            <div class="card mt-4">
                <div class="card-body">
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> Вы уже оставили отзыв на это мероприятие.
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="events.php" class="btn btn-secondary">← Назад к списку</a>
        </div>
    </main>

    <!-- Модальное окно подтверждения удаления -->
    <?php if ($is_admin): ?>
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" style="background: linear-gradient(135deg, var(--wine-cream) 0%, var(--wine-beige) 100%); border: 2px solid var(--deep-burgundy); border-radius: 0;">
                <div class="modal-header" style="border-bottom: 2px solid var(--deep-burgundy);">
                    <h5 class="modal-title" id="deleteModalLabel" style="color: var(--deep-burgundy);">Подтверждение удаления</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Вы уверены, что хотите удалить мероприятие <strong>"<?php echo htmlspecialchars($event['title']); ?>"</strong>?</p>
                    <p class="text-muted">Это действие нельзя отменить. Все записи участников также будут удалены.</p>
                </div>
                <div class="modal-footer" style="border-top: 2px solid var(--wine-gray);">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <form method="POST" action="delete_event.php" class="d-inline">
                        <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                        <button type="submit" class="btn btn-danger">Удалить</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        setInterval(function() {
            const activeElement = document.activeElement;
            const isInputActive = activeElement && (activeElement.tagName === 'INPUT' || activeElement.tagName === 'TEXTAREA' || activeElement.tagName === 'SELECT');
            const isModalOpen = document.querySelector('.modal.show') !== null;
            
            if (!isInputActive && !isModalOpen) {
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

