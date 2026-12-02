<?php

require_once __DIR__ . '/../event_repository/EventRepository.php';
require_once __DIR__ . '/EventFilter.php';
require_once __DIR__ . '/SportsEvent.php';
require_once __DIR__ . '/EventLocation.php';

class EventCatalog
{
    private EventRepository $repository;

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
        $events = $this->repository->getAllEvents();

        $filter = new EventFilter($sport);

        return array_values(array_filter(
            $events,
            function (SportsEvent $event) use ($filter) {
                return $filter->matchesSport($event);
            }
        ));
    }

    public function findSportsEvent(string $eventId): ?SportsEvent
    {
        $events = $this->repository->getAllEvents();

        foreach ($events as $event) {
            if ($event->eventId === $eventId) {
                return $event;
            }
        }

        return null;
    }

    public function getAvailableLocations(): array
    {
        return $this->repository->getAllLocations();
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

        // Validate the selected sport.
        if (!in_array($event->sport, $allowedSports, true)) {
            throw new InvalidArgumentException(
                "Invalid sport selected."
            );
        }

        // Validate the maximum number of players.
        if ($event->maxPlayers < 2 || $event->maxPlayers > 100) {
            throw new InvalidArgumentException(
                "Capacity must be between 2 and 100."
            );
        }

        // Use Utah's local timezone.
        $timezone = new DateTimeZone('America/Denver');

        $dateTime = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $event->date . ' ' . $event->time,
            $timezone
        );

        // Validate the event date and time.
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

        // Verify that the location exists in the database.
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

        // Save the event to TiDB Cloud.
        return $this->repository->createEvent($event);
    }
}
