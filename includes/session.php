<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([getCurrentUserId()]);
    return $stmt->fetch();
}

function isAdmin() {
    if (!isLoggedIn()) {
        return false;
    }
    $user = getCurrentUser();
    return $user && $user['role'] === 'admin';
}

function isOrganizer() {
    if (!isLoggedIn()) {
        return false;
    }
    $user = getCurrentUser();
    return $user && ($user['role'] === 'organizer' || $user['role'] === 'admin');
}

function updateEventStatuses() {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();
    
    $stmt = $pdo->query("
        SELECT id, event_date, duration_minutes, status 
        FROM events 
        WHERE status IN ('planned', 'in_progress')
    ");
    $events = $stmt->fetchAll();
    
    $updated = 0;
    $now = new DateTime();
    
    foreach ($events as $event) {
        $event_date = new DateTime($event['event_date']);
        $duration_minutes = intval($event['duration_minutes'] ?? 0);
        
        if ($duration_minutes > 0) {
            $end_date = clone $event_date;
            $end_date->modify("+{$duration_minutes} minutes");
        } else {
            $end_date = clone $event_date;
        }
        
        if ($now < $event_date) {
            if ($event['status'] !== 'planned') {
                $update_stmt = $pdo->prepare("UPDATE events SET status = 'planned' WHERE id = ?");
                $update_stmt->execute([$event['id']]);
                $updated++;
            }
        } elseif ($now >= $event_date && $now < $end_date) {
            if ($event['status'] !== 'in_progress') {
                $update_stmt = $pdo->prepare("UPDATE events SET status = 'in_progress' WHERE id = ?");
                $update_stmt->execute([$event['id']]);
                $updated++;
            }
        } else {
            if ($event['status'] !== 'completed') {
                $update_stmt = $pdo->prepare("UPDATE events SET status = 'completed' WHERE id = ?");
                $update_stmt->execute([$event['id']]);
                $updated++;
            }
        }
    }
    
    return $updated;
}

function logout() {
    session_destroy();
    header('Location: /index.php');
    exit;
}
?>

