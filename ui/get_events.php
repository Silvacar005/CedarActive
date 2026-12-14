<?php

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../event_catalog_service/EventCatalog.php';
require_once __DIR__ . '/../participation_repository/ParticipationRepository.php';

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$_SESSION['player_key'] ??= bin2hex(random_bytes(32));

try {
    $catalog = new EventCatalog();
    $repository = new ParticipationRepository();

    $sport = $_GET['sport'] ?? '';

    if (!is_string($sport)) {
        $sport = '';
    }

    $sport = trim($sport);

    if ($sport === '' || strtolower($sport) === 'all') {
        $events = $catalog->getAvailableSportsEvents();
    } else {
        $events = $catalog->filterEventsBySport($sport);
    }

    $joinedEventIds = $repository->getJoinedEventIds(
        $_SESSION['player_key']
    );

    echo json_encode([
        'success' => true,
        'message' => empty($events)
            ? 'No events found.'
            : 'Events retrieved successfully.',
        'csrfToken' => $_SESSION['csrf_token'],
        'playerName' => $_SESSION['player_name'] ?? '',
        'joinedEventIds' => $joinedEventIds,
        'events' => $events
    ], JSON_PRETTY_PRINT);

} catch (Throwable $error) {
    error_log($error->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve sports events.',
        'joinedEventIds' => [],
        'events' => []
    ], JSON_PRETTY_PRINT);
}
