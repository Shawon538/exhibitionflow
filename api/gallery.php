<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$exId = isset($_GET['exhibition_id']) ? (int)$_GET['exhibition_id'] : 0;

try {
    if ($exId > 0) {
        $exStmt = $pdo->prepare("SELECT * FROM exhibitions WHERE id = ? AND results_published = 1");
        $exStmt->execute([$exId]);
    } else {
        $exStmt = $pdo->query("SELECT * FROM exhibitions WHERE results_published = 1 ORDER BY id ASC LIMIT 1");
    }
    $exhibition = $exStmt->fetch();

    if (!$exhibition) {
        echo json_encode(['status' => 'error', 'message' => 'Exhibition not found.']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT s.id, s.title, s.caption, s.image_url, s.exif_camera, s.exif_settings, s.avg_score,
               u.id as artist_id, u.name as artist_name, c.name as category_name
        FROM submissions s
        JOIN users u ON s.user_id = u.id
        JOIN categories c ON s.category_id = c.id
        WHERE s.exhibition_id = ? AND s.status = 'SHORTLISTED'
        ORDER BY s.avg_score DESC, s.id DESC
    ");
    $stmt->execute([$exhibition['id']]);
    $artworks = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'exhibition' => [
            'id' => $exhibition['id'],
            'title' => $exhibition['title'],
            'theme' => $exhibition['theme'] ?? 'classic_museum'
        ],
        'data' => $artworks
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>