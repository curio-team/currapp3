<?php

namespace Tests\Feature;

use App\Models\Cohort;
use App\Models\Feedbackmoment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCurriculum;
use Tests\Concerns\Curriculum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use CreatesCurriculum;
    use RefreshDatabase;

    private Curriculum $c;

    protected function setUp(): void
    {
        parent::setUp();

        $this->c = $this->createCurriculum();
        Sanctum::actingAs($this->c->user);
    }

    public function test_user_endpoint_returns_the_authenticated_user(): void
    {
        $this->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('id', $this->c->user->id)
            ->assertJsonMissingPath('remember_token');
    }

    public function test_cohorts_are_listed_newest_first(): void
    {
        Cohort::forceCreate([
            'opleiding_id' => $this->c->opleiding->id,
            'naam' => 'C24 (4jr-sep)',
            'datum_start' => '2024-08-01',
            'datum_eind' => '2028-07-31',
        ]);

        $this->getJson('/api/v1/cohorts')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.naam', 'C25 (4jr-sep)')
            ->assertJsonPath('1.naam', 'C24 (4jr-sep)');
    }

    public function test_cohort_uitvoeren(): void
    {
        $this->getJson("/api/v1/cohorts/{$this->c->cohort->id}/uitvoeren")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $this->c->uitvoer->id)
            ->assertJsonPath('0.blok', 'Blok A');
    }

    public function test_active_uitvoer_for_cohort(): void
    {
        $this->getJson("/api/v1/cohorts/{$this->c->cohort->id}/active-uitvoer")
            ->assertOk()
            ->assertJsonPath('id', $this->c->uitvoer->id)
            ->assertJsonPath('blok', 'Blok A')
            ->assertJsonPath('currentWeek', self::FAKE_WEEK)
            ->assertJsonPath('vakken.0.vak', 'PRG')
            ->assertJsonPath('vakken.0.feedbackmomenten.0.code', 'FABC')
            ->assertJsonPath('vakken.0.feedbackmomenten.0.week', 4);

        // The cohort number is extracted from its name ("C25 ...") for the weeks API.
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/cohort/25'));
    }

    public function test_active_uitvoer_returns_404_when_nothing_is_running(): void
    {
        $this->fakeWeeksApi([
            'schooljaar' => ['start' => '2030-09-01'],
            'semester' => ['volgorde' => 2],
            'week' => ['nummer' => 1],
        ]);

        $this->getJson("/api/v1/cohorts/{$this->c->cohort->id}/active-uitvoer")
            ->assertNotFound()
            ->assertJsonPath('message', 'Geen actieve uitvoer gevonden voor dit cohort');
    }

    public function test_specific_uitvoer_for_cohort(): void
    {
        $this->getJson("/api/v1/cohorts/{$this->c->cohort->id}/uitvoer/{$this->c->uitvoer->id}")
            ->assertOk()
            ->assertJsonPath('id', $this->c->uitvoer->id);

        $this->getJson("/api/v1/cohorts/{$this->c->cohort->id}/uitvoer/9999")
            ->assertNotFound();
    }

    public function test_feedbackmomenten_outside_module_weeks_are_excluded(): void
    {
        // The module runs weeks 1-8; a feedbackmoment in week 12 should not be listed.
        $laat = Feedbackmoment::forceCreate([
            'code' => 'FXYZ',
            'naam' => 'Te laat',
            'points' => 1,
            'cesuur' => 70,
        ]);
        $this->c->versie->feedbackmomenten()->attach($laat, ['week' => 12]);

        $this->getJson("/api/v1/cohorts/{$this->c->cohort->id}/active-uitvoer")
            ->assertOk()
            ->assertJsonCount(1, 'vakken.0.feedbackmomenten')
            ->assertJsonPath('vakken.0.feedbackmomenten.0.code', 'FABC');
    }

    public function test_active_feedbackmomenten_sorted_by_module(): void
    {
        $this->getJson('/api/v1/feedbackmomenten/active-sorted-by-module')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $this->c->uitvoer->id)
            ->assertJsonPath('0.vakken.0.vak', 'PRG')
            ->assertJsonPath('0.vakken.0.modules.0.module', 'WEB-I')
            ->assertJsonPath('0.vakken.0.modules.0.leerlijn', 'WEB')
            ->assertJsonPath('0.vakken.0.modules.0.feedbackmomenten.0.code', 'FABC');
    }

    public function test_weeks_api_failure_is_not_silently_ignored(): void
    {
        $this->fakeWeeksApi([], 500);

        $this->getJson("/api/v1/cohorts/{$this->c->cohort->id}/active-uitvoer")
            ->assertServerError();
    }
}
