<?php

namespace Tests\Feature;

use App\Models\Vak;
use App\Models\VakInUitvoer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCurriculum;
use Tests\Concerns\Curriculum;
use Tests\TestCase;

class UitvoerControllerTest extends TestCase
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

    public function test_points_can_be_edited(): void
    {
        $this->post(route('uitvoeren.edit.points', $this->c->uitvoer), [
            'uitvoeren' => [$this->c->uitvoer->id],
            'points' => 45,
        ])->assertRedirect();

        $this->assertSame(45, $this->c->uitvoer->fresh()->points);
    }

    public function test_weeks_can_be_edited(): void
    {
        $this->post(route('uitvoeren.edit.weeks', $this->c->uitvoer), [
            'uitvoeren' => [$this->c->uitvoer->id],
            'weeks' => 10,
        ])->assertRedirect();

        $this->assertSame(10, $this->c->uitvoer->fresh()->weeks);
    }

    public function test_link_vak_preview_reports_added_and_removed_vakken(): void
    {
        $nieuwVak = Vak::forceCreate(['opleiding_id' => $this->c->opleiding->id, 'naam' => 'DBS', 'volgorde' => 2]);

        $this->post(route('uitvoeren.link.vak.preview', $this->c->uitvoer), [
            'vakken' => [$nieuwVak->id],
            'keuzegroep' => [],
        ])->assertSessionHas('vakken_update_preview', [
            'added' => [$nieuwVak->id],
            'removed' => [$this->c->vak->id],
            'keuzegroep_added' => [],
            'keuzegroep_removed' => [],
        ]);
    }

    public function test_link_vak_adds_and_removes_vakken(): void
    {
        $nieuwVak = Vak::forceCreate(['opleiding_id' => $this->c->opleiding->id, 'naam' => 'DBS', 'volgorde' => 2]);

        $this->post(route('uitvoeren.link.vak', $this->c->uitvoer), [
            'uitvoeren' => [$this->c->uitvoer->id],
            'added' => [$nieuwVak->id],
            'removed' => [$this->c->vak->id],
        ])->assertRedirect();

        $this->assertSame([$nieuwVak->id], $this->c->uitvoer->vakken()->pluck('vak_id')->all());
        $this->assertModelMissing($this->c->vakInUitvoer);
    }

    public function test_link_module_attaches_latest_version(): void
    {
        $v2 = $this->c->module->versies()->create(['versie' => 2]);

        $this->post(route('uitvoeren.link.module', $this->c->uitvoer), [
            'vak_id' => $this->c->vakInUitvoer->id,
            'module_id' => $this->c->module->id,
            'uitvoeren' => [$this->c->uitvoer->id],
            'week_start' => 9,
            'week_eind' => 16,
        ])->assertRedirect();

        $gekoppeld = VakInUitvoer::find($this->c->vakInUitvoer->id)->modules()->where('module_versies.id', $v2->id)->firstOrFail();
        $this->assertSame(9, $gekoppeld->pivot->week_start);
        $this->assertSame(16, $gekoppeld->pivot->week_eind);
    }
}
