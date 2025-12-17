<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getCurrentUser();
if (!$user || $user['role'] !== 'admin') {
    header('Location: events.php');
    exit;
}

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = intval($_POST['event_id'] ?? 0);
    
    if ($event_id > 0) {
        $stmt = $pdo->prepare("SELECT id, title FROM events WHERE id = ?");
        $stmt->execute([$event_id]);
        $event = $stmt->fetch();
        
        if ($event) {
            $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
            if ($stmt->execute([$event_id])) {
                header('Location: events.php?deleted=1');
                exit;
            } else {
                header('Location: event_detail.php?id=' . $event_id . '&error=delete_failed');
                exit;
            }
        }
    }
}

header('Location: events.php');
exit;
?>

