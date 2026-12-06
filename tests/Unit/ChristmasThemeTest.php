<?php

namespace Tests\Unit;

use App\Support\ChristmasTheme;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ChristmasThemeTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_theme_follows_the_configured_period_and_timezone(): void
    {
        Config::set('christmas.enabled', true);
        Config::set('christmas.start', '2026-12-01');
        Config::set('christmas.end', '2026-12-31');
        Config::set('app.timezone', 'UTC');

        Carbon::setTestNow('2026-11-30 12:00:00');
        $this->assertFalse(ChristmasTheme::active());

        Carbon::setTestNow('2026-12-01 00:00:00');
        $this->assertTrue(ChristmasTheme::active());

        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->assertTrue(ChristmasTheme::active());

        Carbon::setTestNow('2026-12-31 23:30:00');
        $this->assertTrue(ChristmasTheme::active());

        Carbon::setTestNow('2027-01-01 00:00:00');
        $this->assertFalse(ChristmasTheme::active());

        Config::set('christmas.enabled', false);
        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->assertFalse(ChristmasTheme::active());

        Config::set('christmas.enabled', true);
        Config::set('app.timezone', 'America/Argentina/Buenos_Aires');
        Carbon::setTestNow(Carbon::parse('2026-12-01 02:30:00', 'UTC'));
        $this->assertFalse(ChristmasTheme::active());

        Carbon::setTestNow(Carbon::parse('2026-12-01 03:30:00', 'UTC'));
        $this->assertTrue(ChristmasTheme::active());
    }
}
