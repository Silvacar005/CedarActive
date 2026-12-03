<?php
session_start();

require_once __DIR__ . '/../event_catalog_service/EventCatalog.php';
require_once __DIR__ . '/../event_catalog_service/SportsEvent.php';
require_once __DIR__ . '/../event_catalog_service/EventLocation.php';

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

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$input = $isPost ? $_POST : $_GET;

// Check whether the user selected a location on the map.
$mapSelected =
    isset($input['latitude']) ||
    isset($input['longitude']);

$latitude = filter_var(
    $input['latitude'] ?? '',
    FILTER_VALIDATE_FLOAT
);

$longitude = filter_var(
    $input['longitude'] ?? '',
    FILTER_VALIDATE_FLOAT
);

$validCoordinates =
    $latitude !== false &&
    $longitude !== false &&
    is_finite($latitude) &&
    is_finite($longitude) &&
    $latitude >= -90 &&
    $latitude <= 90 &&
    $longitude >= -180 &&
    $longitude <= 180;

$locationName = $input['location_name'] ?? '';
$locationId = $input['location_id'] ?? '';

try {

    $locations = $catalog->getAvailableLocations();

    if ($mapSelected && !$validCoordinates) {
        throw new InvalidArgumentException(
            "Invalid map coordinates. Please return to the map."
        );
    }

    if ($isPost) {

        // Protect against invalid requests.
        if (
            !is_string($_POST['csrf_token'] ?? null) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $_POST['csrf_token']
            )
        ) {
            throw new InvalidArgumentException(
                "Invalid request."
            );
        }

        // Prevent repeated event submissions.
        if (time() - ($_SESSION['last_event'] ?? 0) < 60) {
            throw new InvalidArgumentException(
                "Please wait one minute before creating another event."
            );
        }

        $sport = $_POST['sport'] ?? '';
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '';

        $maxPlayers = filter_var(
            $_POST['max_players'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (
            !is_string($sport) ||
            !is_string($date) ||
            !is_string($time) ||
            !is_string($locationId) ||
            $maxPlayers === false
        ) {
            throw new InvalidArgumentException(
                "Invalid event information."
            );
        }

        $selectedLocation = null;

        if ($mapSelected) {

            // Create a location from the selected map coordinates.
            if (!is_string($locationName)) {
                throw new InvalidArgumentException(
                    "Invalid location name."
                );
            }

            $locationName = trim($locationName);

            if (
                $locationName === '' ||
                strlen($locationName) > 100
            ) {
                throw new InvalidArgumentException(
                    "Enter a valid location name."
                );
            }

            $selectedLocation = new EventLocation(
                '',
                $locationName,
                'Iron County, Utah',
                round($latitude, 7),
                round($longitude, 7)
            );

        } else {

            // Find an existing location.
            foreach ($locations as $row) {

                if (
                    (string) $row['location_id'] === $locationId
                ) {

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
        }

        if ($selectedLocation === null) {
            throw new InvalidArgumentException(
                "Invalid location selected."
            );
        }

        // Create the sports event.
        $event = new SportsEvent(
            '',
            $sport,
            $date,
            $time,
            $maxPlayers,
            0,
            $selectedLocation
        );

        // Save the event and location to TiDB.
        if ($catalog->createSportsEvent($event)) {

            $_SESSION['last_event'] = time();
            $_SESSION['event_created'] = true;

            header('Location: create_event.php');
            exit;
        }

        throw new RuntimeException(
            "Event creation failed."
        );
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
    return htmlspecialchars(
        $value,
        ENT_QUOTES,
        'UTF-8'
    );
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

    <?php if ($success): ?>

        <p>
            <a href="index.php">View Event on Map</a>
        </p>

    <?php endif; ?>

    <form method="POST" action="create_event.php">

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

        <?php if ($mapSelected && $validCoordinates): ?>

            <h3>Selected Map Location</h3>

            <input type="hidden"
                   name="latitude"
                   value="<?= escape(number_format($latitude, 7, '.', '')) ?>">

            <input type="hidden"
                   name="longitude"
                   value="<?= escape(number_format($longitude, 7, '.', '')) ?>">

            <p>
                Latitude: <?= escape((string) $latitude) ?>
            </p>

            <p>
                Longitude: <?= escape((string) $longitude) ?>
            </p>

            <label for="location_name">
                Location Name
            </label>

            <input type="text"
                   id="location_name"
                   name="location_name"
                   placeholder="Example: Soccer field at the park"
                   value="<?= escape(is_string($locationName) ? $locationName : '') ?>"
                   maxlength="100"
                   required>

            <p>
                <a href="index.php">Change Map Location</a>
            </p>

        <?php elseif (!$mapSelected): ?>

            <label for="location_id">Location</label>

            <select id="location_id"
                    name="location_id"
                    required>

                <option value="">Select a location</option>

                <?php foreach ($locations as $location): ?>

                    <option
                        value="<?= escape((string) $location['location_id']) ?>"
                        <?= (string) $location['location_id'] === $locationId ? 'selected' : '' ?>
                    >
                        <?= escape($location['name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <p>
                <a href="index.php">
                    Or select a new location on the map
                </a>
            </p>

        <?php else: ?>

            <p>Please return to the map and select a valid location.</p>

        <?php endif; ?>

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

        <button type="submit"
            <?= $mapSelected && !$validCoordinates ? 'disabled' : '' ?>>
            Create Event
        </button>

    </form>

</main>

</body>

</html>
