<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (!isOrganizer()) {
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

    if (empty($title) || empty($description) || empty($location) || empty($event_date)) {
        $error = 'Заполните все обязательные поля';
    } elseif (strtotime($event_date) < time()) {
        $error = 'Дата мероприятия не может быть в прошлом';
    } else {
        $pdo = getDBConnection();
        $user_id = getCurrentUserId();
        
        $stmt = $pdo->prepare("
            INSERT INTO events (title, description, location, event_date, duration_minutes, organizer_id, max_participants) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$title, $description, $location, $event_date, $duration_minutes, $user_id, $max_participants])) {
            $success = 'Мероприятие успешно создано!';
            header('Location: events.php');
            exit;
        } else {
            $error = 'Ошибка при создании мероприятия';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать мероприятие - Платформа для организации субботников и общественных мероприятий</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container my-5">
        <div class="form-container">
            <h2 class="text-center mb-4">Создать мероприятие</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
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

                <button type="submit" class="btn btn-primary w-100 mb-3">Создать мероприятие</button>
                <a href="events.php" class="btn btn-secondary w-100">Отмена</a>
            </form>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

