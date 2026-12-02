<?php

require_once __DIR__ . '/../event_catalog_service/EventCatalog.php';
require_once __DIR__ . '/../event_catalog_service/SportsEvent.php';
require_once __DIR__ . '/../event_catalog_service/EventLocation.php';

session_start();

$catalog = new EventCatalog();
$message = '';
$success = false;

$sports = [
    'Soccer',
    'Basketball',
    'Volleyball',
    'Tennis',
    'Pickleball',
    'Baseball',
    'Softball',
    'Football',
    'Running',
    'Cycling',
    'Golf'
];

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

try {
    $locations = $catalog->getAvailableLocations();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (!is_string($_POST['csrf_token'] ?? null) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new InvalidArgumentException("Invalid request.");
        }

        if (time() - ($_SESSION['last_event'] ?? 0) < 60) {
            throw new InvalidArgumentException(
                "Please wait one minute before creating another event."
            );
        }

        $sport = $_POST['sport'] ?? '';
        $locationId = $_POST['location_id'] ?? '';
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '';

        $maxPlayers = filter_var(
            $_POST['max_players'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!is_string($sport) ||
            !is_string($locationId) ||
            !is_string($date) ||
            !is_string($time) ||
            $maxPlayers === false) {
            throw new InvalidArgumentException(
                "Invalid event information."
            );
        }

        $selectedLocation = null;

        foreach ($locations as $row) {

            if ((string) $row['location_id'] === $locationId) {

                $selectedLocation = new EventLocation(
                    (string) $row['location_id'],
                    $row['name'],
                    $row['address'],
                    (float) $row['latitude'],
                    (float) $row['longitude']
                );

                break;
            }
        }

        if ($selectedLocation === null) {
            throw new InvalidArgumentException(
                "Invalid location selected."
            );
        }

        $event = new SportsEvent(
            '',
            $sport,
            $date,
            $time,
            $maxPlayers,
            0,
            $selectedLocation
        );

        if ($catalog->createSportsEvent($event)) {

            $_SESSION['last_event'] = time();
            $_SESSION['event_created'] = true;

            header('Location: create_event.php');
            exit;
        }

        throw new RuntimeException("Event creation failed.");
    }

    if (!empty($_SESSION['event_created'])) {

        $success = true;
        $message = "Sports event created successfully!";

        unset($_SESSION['event_created']);
    }

} catch (InvalidArgumentException $error) {

    $message = $error->getMessage();

} catch (Throwable $error) {

    error_log($error->getMessage());
    $message = "Unable to process your request.";
}

$locations = $locations ?? [];

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$today = new DateTimeImmutable(
    'now',
    new DateTimeZone('America/Denver')
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Create Event | CedarActive</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<header>

    <h1>CedarActive</h1>

    <p>Create a sports event in Iron County, Utah</p>

    <a href="index.php">Back to Events</a>

</header>

<main>

    <h2>Create a Sports Event</h2>

    <?php if ($message !== ''): ?>

        <p style="color: <?= $success ? 'green' : 'red' ?>">
            <?= escape($message) ?>
        </p>

    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape($_SESSION['csrf_token']) ?>">

        <label for="sport">Sport</label>

        <select id="sport" name="sport" required>

            <option value="">Select a sport</option>

            <?php foreach ($sports as $sport): ?>

                <option value="<?= escape($sport) ?>">
                    <?= escape($sport) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label for="location_id">Location</label>

        <select id="location_id" name="location_id" required>

            <option value="">Select a location</option>

            <?php foreach ($locations as $location): ?>

                <option value="<?= escape((string) $location['location_id']) ?>">
                    <?= escape($location['name']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label for="date">Event Date</label>

        <input type="date"
               id="date"
               name="date"
               min="<?= $today->format('Y-m-d') ?>"
               required>

        <label for="time">Event Time</label>

        <input type="time"
               id="time"
               name="time"
               required>

        <label for="max_players">Maximum Players</label>

        <input type="number"
               id="max_players"
               name="max_players"
               min="2"
               max="100"
               required>

        <button type="submit">Create Event</button>

    </form>

</main>

</body>

</html>
