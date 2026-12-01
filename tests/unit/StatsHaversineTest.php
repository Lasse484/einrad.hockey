<?php

namespace unit;

use PHPUnit\Framework\TestCase;
use Stats;

class StatsHaversineTest extends TestCase
{
    public function testHaversineBerlinHamburg(): void
    {
        // Berlin (52.52, 13.405) – Hamburg (53.551, 9.994): ca. 255 km Luftlinie
        $km = Stats::haversine_km(52.52, 13.405, 53.551, 9.994);
        $this->assertEqualsWithDelta(255, $km, 3);
    }

    public function testHaversineGleicherOrt(): void
    {
        $this->assertSame(0.0, Stats::haversine_km(51.0, 13.7, 51.0, 13.7));
    }
}
