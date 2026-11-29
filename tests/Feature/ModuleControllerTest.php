<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCurriculum;
use Tests\Concerns\Curriculum;
use Tests\TestCase;

class ModuleControllerTest extends TestCase
{
    use CreatesCurriculum;
    use RefreshDatabase;

    private Curriculum $c;

    protected function setUp(): void
    {
        parent::setUp();

        $this->c = $this->createCurriculum();
        $this->actingAs($this->c->user);
    }

    public function test_module_can_be_updated(): void
    {
        $this->post(route('opleidingen.modules.update', [$this->c->opleiding, $this->c->module]), [
            'naam' => 'WEB-1',
            'omschrijving' => 'Nieuwe omschrijving',
            'map_url' => 'https://example.test/map',
        ])->assertRedirect();

        $module = $this->c->module->fresh();
        $this->assertSame('WEB-1', $module->naam);
        $this->assertSame('https://example.test/map', $module->map_url);
    }

    public function test_module_update_requires_a_name(): void
    {
        $this->post(route('opleidingen.modules.update', [$this->c->opleiding, $this->c->module]), ['naam' => ''])
            ->assertSessionHasErrors('naam');
    }

    public function test_new_version_copies_feedbackmomenten(): void
    {
        $response = $this->post(route('opleidingen.modules.versie.create', [$this->c->opleiding, $this->c->module]));

        $nieuw = $this->c->module->versies()->where('versie', 2)->firstOrFail();
        $response->assertRedirect(route('opleidingen.modules.show.versie', [$this->c->opleiding, $this->c->module, $nieuw]));

        $this->assertSame($this->c->versie->hoofdauteur_id, $nieuw->hoofdauteur_id);
        $this->assertSame(['FABC'], $nieuw->feedbackmomenten->pluck('code')->all());
        $this->assertSame(4, $nieuw->feedbackmomenten->first()->pivot->week);
    }

    public function test_feedbackmoment_can_be_added_to_a_version(): void
    {
        $this->from(route('opleidingen.modules.show.versie', [$this->c->opleiding, $this->c->module, $this->c->versie]))
            ->post(route('opleidingen.modules.fbm.create', [$this->c->opleiding, $this->c->module, $this->c->versie]), [
                'naam' => 'Portfolio',
                'cesuur' => 60,
                'week' => 7,
                'checks' => 'Compleet',
            ])
            ->assertRedirect(route('opleidingen.modules.show.versie', [$this->c->opleiding, $this->c->module, $this->c->versie]));

        $fbm = $this->c->versie->feedbackmomenten()->where('naam', 'Portfolio')->firstOrFail();
        $this->assertSame(7, $fbm->pivot->week);
        $this->assertMatchesRegularExpression('/^F[2-9A-Z]{3}$/', $fbm->code);
    }

    public function test_feedbackmoment_validation(): void
    {
        $this->post(route('opleidingen.modules.fbm.create', [$this->c->opleiding, $this->c->module, $this->c->versie]), [
            'cesuur' => 10,
            'week' => 0,
        ])->assertSessionHasErrors(['naam', 'cesuur', 'week']);

        $this->assertCount(1, $this->c->versie->feedbackmomenten()->get());
    }
}
