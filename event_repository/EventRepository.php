
<?php

require_once __DIR__ . '/../event_catalog_service/SportsEvent.php';
require_once __DIR__ . '/../event_catalog_service/EventLocation.php';

class EventRepository
{
    public function getAllEvents(): array
    {
        $json = file_get_contents(__DIR__ . '/events.json');

        if ($json === false) {
            throw new RuntimeException("Unable to read events.");
        }

        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $events = [];

        foreach ($data as $item) {
            $location = new EventLocation(
                $item['location']['locationId'],
                $item['location']['name'],
                $item['location']['address'],
                $item['location']['latitude'],
                $item['location']['longitude']
            );

            $events[] = new SportsEvent(
                $item['eventId'],
                $item['sport'],
                $item['date'],
                $item['time'],
                $item['maxPlayers'],
                $item['participantCount'],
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
