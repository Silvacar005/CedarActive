<?php

require_once __DIR__ . '/../event_repository/EventRepository.php';
require_once __DIR__ . '/EventFilter.php';
require_once __DIR__ . '/SportsEvent.php';
require_once __DIR__ . '/EventLocation.php';
require_once __DIR__ . '/IronCountyBoundary.php';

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

        // Validate player capacity.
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

        // Only allow future events.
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

        // Check whether the location already exists.
        if ($event->location->locationId !== '') {

            $validLocation = false;

            foreach ($this->repository->getAllLocations() as $row) {

                if (
                    (string) $row['location_id'] ===
                    (string) $event->location->locationId
                ) {

                    // Use trusted database location information.
                    $event->location = new EventLocation(
                        (string) $row['location_id'],
                        $row['name'],
                        $row['address'],
                        (float) $row['latitude'],
                        (float) $row['longitude']
                    );

                    $validLocation = true;
                    break;
                }
            }

            if (!$validLocation) {
                throw new InvalidArgumentException(
                    "Invalid location selected."
                );
            }
        }

        // Validate both new and existing locations.
        $this->validateMapLocation($event->location);

        // Save the event to TiDB Cloud.
        return $this->repository->createEvent($event);
    }

    private function validateMapLocation(
        EventLocation $location
    ): void
    {
        $latitude = $location->latitude;
        $longitude = $location->longitude;

        // Validate geographic coordinates.
        if (
            !is_finite($latitude) ||
            !is_finite($longitude) ||
            $latitude < -90 ||
            $latitude > 90 ||
            $longitude < -180 ||
            $longitude > 180
        ) {
            throw new InvalidArgumentException(
                "Invalid map coordinates."
            );
        }

        // Only allow events inside Iron County.
        if (!IronCountyBoundary::contains(
            $latitude,
            $longitude
        )) {
            throw new InvalidArgumentException(
                "Sports events must be located inside Iron County, Utah."
            );
        }

        // Validate the location name.
        $name = trim($location->name);

        if ($name === '' || strlen($name) > 100) {
            throw new InvalidArgumentException(
                "Enter a valid location name."
            );
        }
    }
}
