<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesCurriculum;
use Tests\Concerns\Curriculum;
use Tests\TestCase;

/**
 * Renders every authenticated page with a realistic dataset. This catches
 * broken Blade views, renamed relations/columns and missing routes early.
 */
class PageSmokeTest extends TestCase
{
    use CreatesCurriculum;
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'opleiding overzicht' => [fn (Curriculum $c) => route('opleidingen.show', $c->opleiding)],
            'blokken' => [fn (Curriculum $c) => route('opleidingen.blokken', $c->opleiding)],
            'leerlijnen' => [fn (Curriculum $c) => route('opleidingen.leerlijnen', $c->opleiding)],
            'vakken' => [fn (Curriculum $c) => route('opleidingen.vakken', $c->opleiding)],
            'modules' => [fn (Curriculum $c) => route('opleidingen.modules', $c->opleiding)],
            'module versie' => [fn (Curriculum $c) => route('opleidingen.modules.show.versie', [$c->opleiding, $c->module, $c->versie])],
            'cohorten' => [fn (Curriculum $c) => route('opleidingen.cohorten', $c->opleiding)],
            'cohort' => [fn (Curriculum $c) => route('opleidingen.cohorten.show', [$c->opleiding, $c->cohort])],
            'uitvoer' => [fn (Curriculum $c) => route('opleidingen.uitvoeren.show', [$c->opleiding, $c->uitvoer])],
            'studiepuntenplan uitvoer' => [fn (Curriculum $c) => route('studiepuntenplan.uitvoer.show', $c->uitvoer)],
            'studiepuntenplan vak' => [fn (Curriculum $c) => route('studiepuntenplan.vak.show', $c->vakInUitvoer)],
            'rapportage llc' => [fn (Curriculum $c) => route('opleidingen.rapportage.llc', $c->opleiding)],
            'rapportage llc 2' => [fn (Curriculum $c) => route('opleidingen.rapportage.llc.2', $c->opleiding)],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_renders(\Closure $url): void
    {
        $c = $this->createCurriculum();

        $this->actingAs($c->user)
            ->get($url($c))
            ->assertOk();
    }

    public function test_pages_render_for_an_empty_opleiding(): void
    {
        $c = $this->createCurriculum();
        $leeg = $c->opleiding->replicate();
        $leeg->naam = 'Leeg';
        $leeg->save();

        foreach (['opleidingen.show', 'opleidingen.blokken', 'opleidingen.leerlijnen', 'opleidingen.vakken', 'opleidingen.modules', 'opleidingen.cohorten', 'opleidingen.rapportage.llc', 'opleidingen.rapportage.llc.2'] as $route) {
            $this->actingAs($c->user)
                ->get(route($route, $leeg))
                ->assertOk();
        }
    }

    public function test_pages_show_curriculum_data(): void
    {
        $c = $this->createCurriculum();
        $this->actingAs($c->user);

        $this->get(route('opleidingen.vakken', $c->opleiding))->assertSee('Programmeren');
        $this->get(route('opleidingen.leerlijnen', $c->opleiding))->assertSee('WEB');
        $this->get(route('opleidingen.modules', $c->opleiding))->assertSee('WEB-I');
        $this->get(route('opleidingen.cohorten', $c->opleiding))->assertSee('C25 (4jr-sep)');
        $this->get(route('opleidingen.blokken', $c->opleiding))->assertSee('Blok A');
        $this->get(route('opleidingen.modules.show.versie', [$c->opleiding, $c->module, $c->versie]))->assertSee('Eerste website');
    }

    public function test_opleiding_overzicht_shows_the_current_uitvoer(): void
    {
        $c = $this->createCurriculum();

        $this->actingAs($c->user)
            ->get(route('opleidingen.show', $c->opleiding))
            ->assertOk()
            ->assertViewHas('uitvoeren_actueel', fn ($uitvoeren) => $uitvoeren->pluck('id')->all() === [$c->uitvoer->id])
            ->assertViewHas('uitvoeren_verleden', fn ($uitvoeren) => $uitvoeren->isEmpty())
            ->assertViewHas('uitvoeren_toekomst', fn ($uitvoeren) => $uitvoeren->isEmpty());
    }

    public function test_module_redirects_to_its_latest_version(): void
    {
        $c = $this->createCurriculum();
        $v2 = $c->module->versies()->create(['versie' => 2]);

        $this->actingAs($c->user)
            ->get(route('opleidingen.modules.show', [$c->opleiding, $c->module]))
            ->assertRedirect(route('opleidingen.modules.show.versie', [$c->opleiding, $c->module, $v2]));
    }

    public function test_unknown_records_return_404(): void
    {
        $c = $this->createCurriculum();

        $this->actingAs($c->user)
            ->get('/opleidingen/9999/vakken')
            ->assertNotFound();
    }
}
