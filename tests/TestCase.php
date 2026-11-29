<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * The "current week" the fake weeks API reports by default.
     * Matches the "actueel" uitvoer created by CreatesCurriculum.
     */
    public const FAKE_SCHOOLJAAR = 2025;

    public const FAKE_SEMESTER = 1;

    public const FAKE_WEEK = 5;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeWeeksApi();
    }

    /**
     * Runs after the app boots but before RefreshDatabase wipes the database:
     * refuse to run against anything but the in-memory SQLite test database
     * (e.g. when a cached config points at the development MySQL database).
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            $this->fail("Tests must use the in-memory SQLite database, but got [{$connection}: {$database}]. Run `php artisan config:clear` and check phpunit.xml.");
        }

        return parent::setUpTraits();
    }

    /**
     * Fake the external weeks API (see App\Services\WeeksApi). Calling this
     * again replaces the previous fake, so tests can simulate other weeks.
     * Any other outgoing HTTP request makes the test fail.
     */
    protected function fakeWeeksApi(?array $response = null, int $status = 200): void
    {
        Http::swap(new HttpFactory($this->app['events']));
        Http::preventStrayRequests();

        $response ??= [
            'schooljaar' => ['start' => self::FAKE_SCHOOLJAAR.'-09-01', 'eind' => (self::FAKE_SCHOOLJAAR + 1).'-07-31'],
            'semester' => ['volgorde' => self::FAKE_SEMESTER],
            'week' => ['nummer' => self::FAKE_WEEK],
        ];

        Http::fake([
            weeks_api_url('*') => Http::response($response, $status),
        ]);
    }
}
