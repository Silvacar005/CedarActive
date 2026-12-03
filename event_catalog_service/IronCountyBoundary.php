<?php

class IronCountyBoundary
{
    public static function contains(
        float $latitude,
        float $longitude
    ): bool
    {
        $path = __DIR__ . '/iron_county.geojson';

        if (!is_file($path)) {
            throw new RuntimeException(
                "County boundary file is missing."
            );
        }

        $data = json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        foreach ($data['features'] ?? [] as $feature) {

            if (
                (string) ($feature['properties']['GEOID'] ?? '')
                !== '49021'
            ) {
                continue;
            }

            $geometry = $feature['geometry'];

            if ($geometry['type'] === 'Polygon') {

                $polygons = [$geometry['coordinates']];

            } elseif ($geometry['type'] === 'MultiPolygon') {

                $polygons = $geometry['coordinates'];

            } else {

                continue;
            }

            foreach ($polygons as $polygon) {

                if (self::insidePolygon(
                    $longitude,
                    $latitude,
                    $polygon
                )) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function insidePolygon(
        float $x,
        float $y,
        array $polygon
    ): bool
    {
        if (
            empty($polygon) ||
            !self::insideRing($x, $y, $polygon[0])
        ) {
            return false;
        }

        // Exclude any holes inside the polygon.
        for ($i = 1; $i < count($polygon); $i++) {

            if (self::insideRing($x, $y, $polygon[$i])) {
                return false;
            }
        }

        return true;
    }

    private static function insideRing(
        float $x,
        float $y,
        array $ring
    ): bool
    {
        $inside = false;
        $count = count($ring);

        for (
            $i = 0, $j = $count - 1;
            $i < $count;
            $j = $i++
        ) {

            $xi = $ring[$i][0];
            $yi = $ring[$i][1];

            $xj = $ring[$j][0];
            $yj = $ring[$j][1];

            $intersects =
                (($yi > $y) !== ($yj > $y)) &&
                ($x < ($xj - $xi) *
                    ($y - $yi) /
                    ($yj - $yi) + $xi);

            if ($intersects) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}
