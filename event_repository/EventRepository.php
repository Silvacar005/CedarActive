<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../event_catalog_service/SportsEvent.php';
require_once __DIR__ . '/../event_catalog_service/EventLocation.php';

class EventRepository
{
    public function getAllEvents(): array
    {
        $pdo = Database::connect();

        $sql = "
            SELECT
                e.event_id,
                e.sport,
                e.event_date,
                e.event_time,
                e.max_players,
                e.participant_count,
                l.location_id,
                l.name,
                l.address,
                l.latitude,
                l.longitude
            FROM sports_events e
            JOIN locations l
                ON e.location_id = l.location_id
            ORDER BY e.event_date, e.event_time
        ";

        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll();

        $events = [];

        foreach ($rows as $row) {

            $location = new EventLocation(
                (string) $row['location_id'],
                $row['name'],
                $row['address'],
                (float) $row['latitude'],
                (float) $row['longitude']
            );

            $events[] = new SportsEvent(
                (string) $row['event_id'],
                $row['sport'],
                $row['event_date'],
                substr($row['event_time'], 0, 5),
                (int) $row['max_players'],
                (int) $row['participant_count'],
                $location
            );
        }

        return $events;
    }

    public function getAllLocations(): array
    {
        $pdo = Database::connect();

        $stmt = $pdo->query("
            SELECT location_id, name, address,
                   latitude, longitude
            FROM locations
            ORDER BY name
        ");

        return $stmt->fetchAll();
    }

    public function createEvent(SportsEvent $event): bool
    {
        $pdo = Database::connect();

        $pdo->beginTransaction();

        try {

            $locationId = $event->location->locationId;

            // Create or reuse a map-selected location.
            if ($locationId === '') {

                $latitude = $event->location->latitude;
                $longitude = $event->location->longitude;

                // Check whether the location already exists.
                $stmt = $pdo->prepare("
                    SELECT location_id
                    FROM locations
                    WHERE latitude = :latitude
                    AND longitude = :longitude
                    LIMIT 1
                ");

                $stmt->execute([
                    'latitude' => $latitude,
                    'longitude' => $longitude
                ]);

                $existingLocation = $stmt->fetch();

                if ($existingLocation) {

                    // Reuse the existing location.
                    $locationId =
                        $existingLocation['location_id'];

                } else {

                    // Create a new location.
                    $stmt = $pdo->prepare("
                        INSERT INTO locations
                        (
                            name,
                            address,
                            latitude,
                            longitude
                        )
                        VALUES
                        (
                            :name,
                            :address,
                            :latitude,
                            :longitude
                        )
                    ");

                    $stmt->execute([
                        'name' => $event->location->name,
                        'address' => $event->location->address,
                        'latitude' => $latitude,
                        'longitude' => $longitude
                    ]);

                    $locationId = $pdo->lastInsertId();
                }
            }

            // Save the sports event.
            $stmt = $pdo->prepare("
                INSERT INTO sports_events
                (
                    sport,
                    location_id,
                    event_date,
                    event_time,
                    max_players,
                    participant_count
                )
                VALUES
                (
                    :sport,
                    :location_id,
                    :event_date,
                    :event_time,
                    :max_players,
                    0
                )
            ");

            $created = $stmt->execute([
                'sport' => $event->sport,
                'location_id' => $locationId,
                'event_date' => $event->date,
                'event_time' => $event->time,
                'max_players' => $event->maxPlayers
            ]);

            if (!$created) {
                throw new RuntimeException(
                    "Unable to create event."
                );
            }

            $pdo->commit();

            return true;

        } catch (Throwable $error) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }
}
