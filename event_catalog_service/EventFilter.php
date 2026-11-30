
<?php

require_once __DIR__ . '/SportsEvent.php';

class EventFilter
{
    public $sport;

    public function __construct(string $sport)
    {
        $this->sport = $sport;
    }

    public function matchesSport(SportsEvent $event): bool
    {
        return strcasecmp($this->sport, $event->sport) === 0;
    }
}
