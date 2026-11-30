
<?php

require_once __DIR__ . '/../event_repository/EventRepository.php';
require_once __DIR__ . '/EventFilter.php';

class EventCatalog
{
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
        // Future implementation.
        return false;
    }
}
