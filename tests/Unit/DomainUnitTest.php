<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FakeEventRepository extends EventRepository
{
    public array $events = [];
    public array $locations = [];

    public function getAllEvents(): array
    {
        return $this->events;
    }

    public function getAllLocations(): array
    {
        return $this->locations;
    }

    public function createEvent(SportsEvent $event): bool
    {
        return true;
    }
}

final class DomainUnitTest extends TestCase
{
    private function location(
        string $locationId = '',
        float $latitude = 37.6775000,
        float $longitude = -113.0619000,
        string $name = 'Test Venue'
    ): EventLocation {
        return new EventLocation(
            $locationId,
            $name,
            'Iron County, Utah',
            $latitude,
            $longitude
        );
    }

    private function event(
        string $sport = 'Soccer',
        int $maxPlayers = 10,
        int $participantCount = 0,
        ?EventLocation $location = null,
        string $date = '2030-06-01',
        string $time = '18:00'
    ): SportsEvent {
        return new SportsEvent(
            '',
            $sport,
            $date,
            $time,
            $maxPlayers,
            $participantCount,
            $location ?? $this->location()
        );
    }

    private function catalogWithFakeRepository(
        array $events = [],
        array $locations = []
    ): array {
        $catalog = new EventCatalog();
        $fake = new FakeEventRepository();
        $fake->events = $events;
        $fake->locations = $locations;

        $reflection = new ReflectionObject($catalog);
        $property = $reflection->getProperty('repository');
        $property->setValue($catalog, $fake);

        return [$catalog, $fake];
    }

    public function testSportsEventHasAvailableSpotsAndReportsCount(): void
    {
        $open = $this->event(maxPlayers: 10, participantCount: 4);
        $full = $this->event(maxPlayers: 2, participantCount: 2);

        $this->assertTrue($open->hasAvailableSpots());
        $this->assertSame(6, $open->getAvailableSpots());
        $this->assertFalse($full->hasAvailableSpots());
        $this->assertSame(0, $full->getAvailableSpots());
    }

    public function testEventFilterMatchesSportCaseInsensitively(): void
    {
        $filter = new EventFilter('sOcCeR');
        $event = $this->event(sport: 'Soccer');

        $this->assertTrue($filter->matchesSport($event));
        $this->assertFalse((new EventFilter('Tennis'))->matchesSport($event));
    }

    public function testIronCountyBoundaryContainsCedarCityAndExcludesSaltLakeCity(): void
    {
        $this->assertTrue(IronCountyBoundary::contains(37.6775, -113.0619));
        $this->assertFalse(IronCountyBoundary::contains(40.7608, -111.8910));
    }

    #[DataProvider('invalidCapacityProvider')]
    public function testCreateSportsEventRejectsInvalidCapacity(int $capacity): void
    {
        [$catalog] = $this->catalogWithFakeRepository();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Capacity must be between 2 and 100.');
        $catalog->createSportsEvent($this->event(maxPlayers: $capacity));
    }

    public static function invalidCapacityProvider(): array
    {
        return [[1], [101]];
    }

    public function testCreateSportsEventRejectsInvalidSport(): void
    {
        [$catalog] = $this->catalogWithFakeRepository();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid sport selected.');
        $catalog->createSportsEvent($this->event(sport: 'Cricket'));
    }

    public function testCreateSportsEventRejectsPastDate(): void
    {
        [$catalog] = $this->catalogWithFakeRepository();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Select a valid future date and time.');
        $catalog->createSportsEvent($this->event(date: '2020-01-01', time: '18:00'));
    }

    public function testCreateSportsEventRejectsMalformedTime(): void
    {
        [$catalog] = $this->catalogWithFakeRepository();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Select a valid future date and time.');
        $catalog->createSportsEvent($this->event(time: '25:99'));
    }

    public function testCreateSportsEventRejectsLocationOutsideIronCounty(): void
    {
        [$catalog] = $this->catalogWithFakeRepository();
        $outside = $this->location(
            latitude: 40.7608,
            longitude: -111.8910,
            name: 'Salt Lake Venue'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Sports events must be located inside Iron County, Utah.');
        $catalog->createSportsEvent($this->event(location: $outside));
    }

    public function testFilterEventsBySportReturnsMatchesAndEmptyResult(): void
    {
        [$catalog] = $this->catalogWithFakeRepository([
            $this->event(sport: 'Soccer'),
            $this->event(sport: 'Tennis')
        ]);

        $matches = $catalog->filterEventsBySport('soccer');
        $empty = $catalog->filterEventsBySport('Golf');

        $this->assertCount(1, $matches);
        $this->assertSame('Soccer', $matches[0]->sport);
        $this->assertSame([], $empty);
    }
}
