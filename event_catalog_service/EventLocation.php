
<?php

class EventLocation
{
    public $locationId;
    public $name;
    public $address;
    public $latitude;
    public $longitude;

    public function __construct(
        $locationId,
        $name,
        $address,
        $latitude,
        $longitude
    ) {
        $this->locationId = $locationId;
        $this->name = $name;
        $this->address = $address;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getMapCoordinates(): string
    {
        return $this->latitude . "," . $this->longitude;
    }
}
