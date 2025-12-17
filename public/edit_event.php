<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$pdo = getDBConnection();
$event_id = intval($_GET['id'] ?? 0);
$user_id = getCurrentUserId();
$user = getCurrentUser();
$is_admin = ($user && $user['role'] === 'admin');

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event || (!$is_admin && $event['organizer_id'] != $user_id)) {
    header('Location: events.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $event_date = $_POST['event_date'] ?? '';
    $duration_minutes = intval($_POST['duration_minutes'] ?? 0);
    $max_participants = intval($_POST['max_participants'] ?? 0);
    $status = $_POST['status'] ?? 'planned';

    if (empty($title) || empty($description) || empty($location) || empty($event_date)) {
        $error = 'Заполните все обязательные поля';
    } else {
        if ($is_admin) {
            $stmt = $pdo->prepare("
                UPDATE events 
                SET title = ?, description = ?, location = ?, event_date = ?, 
                    duration_minutes = ?, max_participants = ?, status = ?
                WHERE id = ?
            ");
            $params = [$title, $description, $location, $event_date, $duration_minutes, $max_participants, $status, $event_id];
        } else {
            $stmt = $pdo->prepare("
                UPDATE events 
                SET title = ?, description = ?, location = ?, event_date = ?, 
                    duration_minutes = ?, max_participants = ?, status = ?
                WHERE id = ? AND organizer_id = ?
            ");
            $params = [$title, $description, $location, $event_date, $duration_minutes, $max_participants, $status, $event_id, $user_id];
        }
        
        if ($stmt->execute($params)) {
            header('Location: event_detail.php?id=' . $event_id);
            exit;
        } else {
            $error = 'Ошибка при обновлении мероприятия';
        }
    }
} else {
    $_POST = $event;
    $_POST['event_date'] = date('Y-m-d\TH:i', strtotime($event['event_date']));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать мероприятие - Платформа для организации субботников и общественных мероприятий</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container my-5">
        <div class="form-container">
            <h2 class="text-center mb-4">Редактировать мероприятие</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="title" class="form-label">Название мероприятия *</label>
                    <input type="text" class="form-control" id="title" name="title" required 
                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Описание *</label>
                    <textarea class="form-control" id="description" name="description" rows="5" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="location" class="form-label">Место проведения *</label>
                    <input type="text" class="form-control" id="location" name="location" required 
                           value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label for="event_date" class="form-label">Дата и время начала *</label>
                    <input type="datetime-local" class="form-control" id="event_date" name="event_date" required 
                           value="<?php echo htmlspecialchars($_POST['event_date'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label for="duration_minutes" class="form-label">Длительность мероприятия (в минутах)</label>
                    <input type="number" class="form-control" id="duration_minutes" name="duration_minutes" 
                           min="0" step="15" placeholder="Например: 120 (2 часа)" 
                           value="<?php echo htmlspecialchars($_POST['duration_minutes'] ?? '0'); ?>">
                    <small class="form-text text-muted">Укажите 0, если длительность не важна. Минимальный шаг - 15 минут.</small>
                </div>

                <div class="mb-3">
                    <label for="max_participants" class="form-label">Максимальное количество участников (0 = без ограничений)</label>
                    <input type="number" class="form-control" id="max_participants" name="max_participants" 
                           min="0" value="<?php echo htmlspecialchars($_POST['max_participants'] ?? '0'); ?>">
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label">Статус</label>
                    <select class="form-select" id="status" name="status">
                        <option value="planned" <?php echo (($_POST['status'] ?? 'planned') === 'planned') ? 'selected' : ''; ?>>Запланировано</option>
                        <option value="in_progress" <?php echo (($_POST['status'] ?? '') === 'in_progress') ? 'selected' : ''; ?>>В процессе</option>
                        <option value="completed" <?php echo (($_POST['status'] ?? '') === 'completed') ? 'selected' : ''; ?>>Завершено</option>
                        <option value="cancelled" <?php echo (($_POST['status'] ?? '') === 'cancelled') ? 'selected' : ''; ?>>Отменено</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary w-100 mb-3">Сохранить изменения</button>
                <a href="event_detail.php?id=<?php echo $event_id; ?>" class="btn btn-secondary w-100">Отмена</a>
            </form>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

