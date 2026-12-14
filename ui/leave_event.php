<?php

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../participation_repository/ParticipationRepository.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed.'
        ]);

        exit;
    }

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        http_response_code(403);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid request.'
        ]);

        exit;
    }

    $eventId = filter_var(
        $_POST['event_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($eventId === false) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Invalid event.'
        ]);

        exit;
    }

    if (empty($_SESSION['player_key'])) {
        http_response_code(409);

        echo json_encode([
            'success' => false,
            'message' => 'You have not joined this event.'
        ]);

        exit;
    }

    $repository = new ParticipationRepository();

    $result = $repository->leaveEvent(
        (int) $eventId,
        $_SESSION['player_key']
    );

    http_response_code($result['success'] ? 200 : 409);

    echo json_encode($result);

} catch (Throwable $error) {
    error_log($error->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to leave the event.'
    ]);
}
