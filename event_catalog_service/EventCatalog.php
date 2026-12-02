
<?php

require_once __DIR__ . '/../event_repository/EventRepository.php';
require_once __DIR__ . '/EventFilter.php';

class EventCatalog
{   
    public function getAvailableLocations(): array
    {
        return $this->repository->getAllLocations();
    }
        private $repository;

    public function __construct()
    {
        $this->repository = new EventRepository();
    }

    public function getAvailableSportsEvents(): array
    {
        return $this->repository->getAllEvents();
    }

    public function filterEventsBySport(string $sport): array
    {
        $filter = new EventFilter($sport);
        $events = $this->getAvailableSportsEvents();

        return array_values(array_filter(
            $events,
            function ($event) use ($filter) {
                return $filter->matchesSport($event);
            }
        ));
    }

    public function findSportsEvent(string $eventId): ?SportsEvent
    {
        foreach ($this->getAvailableSportsEvents() as $event) {
            if ($event->eventId === $eventId) {
                return $event;
            }
        }

        return null;
    }

    public function createSportsEvent(SportsEvent $event): bool
{
    $allowedSports = [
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

    if (!in_array($event->sport, $allowedSports, true)) {
        throw new InvalidArgumentException(
            "Invalid sport selected."
        );
    }

    if ($event->maxPlayers < 2 || $event->maxPlayers > 100) {
        throw new InvalidArgumentException(
            "Capacity must be between 2 and 100."
        );
    }

    $timezone = new DateTimeZone('America/Denver');

    $dateTime = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i',
        $event->date . ' ' . $event->time,
        $timezone
    );

    if (
        $dateTime === false ||
        $dateTime->format('Y-m-d H:i') !==
            $event->date . ' ' . $event->time ||
        $dateTime <= new DateTimeImmutable('now', $timezone)
    ) {
        throw new InvalidArgumentException(
            "Select a valid future date and time."
        );
    }

    $validLocation = false;

    foreach ($this->repository->getAllLocations() as $location) {
        if (
            (string) $location['location_id'] ===
            (string) $event->location->locationId
        ) {
            $validLocation = true;
            break;
        }
    }

    if (!$validLocation) {
        throw new InvalidArgumentException(
            "Please select an approved location."
        );
    }

    return $this->repository->createEvent($event);
}
}
