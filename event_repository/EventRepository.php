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

        $sql = "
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
        ";

        $stmt = $pdo->prepare($sql);

        return $stmt->execute([
            'sport' => $event->sport,
            'location_id' => $event->location->locationId,
            'event_date' => $event->date,
            'event_time' => $event->time,
            'max_players' => $event->maxPlayers
        ]);
    }
}
