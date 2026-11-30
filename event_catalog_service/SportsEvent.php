
<?php

require_once __DIR__ . '/EventLocation.php';

class SportsEvent
{
    public $eventId;
    public $sport;
    public $date;
    public $time;
    public $maxPlayers;
    public $participantCount;
    public $location;

    public function __construct(
        $eventId,
        $sport,
        $date,
        $time,
        $maxPlayers,
        $participantCount,
        EventLocation $location
    ) {
        $this->eventId = $eventId;
        $this->sport = $sport;
        $this->date = $date;
        $this->time = $time;
        $this->maxPlayers = $maxPlayers;
        $this->participantCount = $participantCount;
        $this->location = $location;
    }

    public function getEventInformation(): string
    {
        return $this->sport . " at " .
               $this->location->name . " on " .
               $this->date . " at " . $this->time;
    }

    public function hasAvailableSpots(): bool
    {
        return $this->participantCount < $this->maxPlayers;
    }

    public function getAvailableSpots(): int
    {
        return $this->maxPlayers - $this->participantCount;
    }

    public function addPlayer(Player $player): bool
    {
        // Future implementation.
        return false;
    }
}
