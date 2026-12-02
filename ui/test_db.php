<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/Database.php';

try {
    $pdo = Database::connect();

    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM sports_events"
    );

    echo json_encode([
        'success' => true,
        'message' => 'Connected to TiDB Cloud!',
        'totalEvents' => (int) $stmt->fetchColumn()
    ]);

} catch (Throwable $error) {
    error_log($error->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed.'
    ]);
}
