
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
}
