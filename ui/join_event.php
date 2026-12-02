<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../participation_repository/ParticipationRepository.php';

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
        exit;
    }

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '') ||
        !is_string($_POST['event_id'] ?? null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }

    $eventId = filter_var($_POST['event_id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);

    if ($eventId === false) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid event.']);
        exit;
    }

    $lastJoin = (int) ($_SESSION['last_join'] ?? 0);
    if (time() - $lastJoin < 10) {
        echo json_encode(['success' => false, 'message' => 'Please wait a few seconds before joining again.']);
        exit;
    }

    $_SESSION['player_key'] ??= bin2hex(random_bytes(32));

    $repository = new ParticipationRepository();
    $result = $repository->joinEvent((int) $eventId, $_SESSION['player_key']);

    if ($result['success']) {
        $_SESSION['last_join'] = time();
    }

    http_response_code($result['success'] ? 200 : 409);
    echo json_encode($result);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to join the event.']);
}
