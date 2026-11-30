
<?php

require_once __DIR__ . '/../event_catalog_service/EventCatalog.php';

header('Content-Type: application/json');

try {
    $catalog = new EventCatalog();
    $sport = trim($_GET['sport'] ?? '');

    if ($sport === '' || strtolower($sport) === 'all') {
        $events = $catalog->getAvailableSportsEvents();
    } else {
        $events = $catalog->filterEventsBySport($sport);
    }

    echo json_encode([
        'success' => true,
        'message' => empty($events)
            ? 'No events found.'
            : 'Events retrieved successfully.',
        'events' => $events
    ], JSON_PRETTY_PRINT);

} catch (Throwable $error) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve sports events.',
        'events' => []
    ], JSON_PRETTY_PRINT);
}
