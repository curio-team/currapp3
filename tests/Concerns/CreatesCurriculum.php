<?php

namespace Tests\Concerns;

use App\Models\Blok;
use App\Models\Cohort;
use App\Models\Feedbackmoment;
use App\Models\Leerlijn;
use App\Models\Module;
use App\Models\ModuleVersie;
use App\Models\Opleiding;
use App\Models\Team;
use App\Models\Uitvoer;
use App\Models\User;
use App\Models\Vak;
use App\Models\VakInUitvoer;
use Tests\TestCase;

/**
 * Builds a small but fully connected curriculum, so feature tests can render
 * real pages without depending on the (randomised) DatabaseSeeder.
 */
trait CreatesCurriculum
{
    protected function createUser(array $attributes = []): User
    {
        return User::forceCreate(array_merge([
            'id' => 'ab01',
            'name' => 'Test Docent',
            'email' => 'ab01@example.test',
            'type' => 'teacher',
        ], $attributes));
    }

    protected function createCurriculum(?User $user = null): Curriculum
    {
        $c = new Curriculum;

        $c->user = $user ?? $this->createUser();

        $c->team = Team::forceCreate(['naam' => 'TT-SD']);
        $c->team->users()->attach($c->user->id);

        $c->opleiding = Opleiding::forceCreate([
            'team_id' => $c->team->id,
            'eigenaar_id' => $c->user->id,
            'naam' => 'SD',
            'omschrijving' => 'Software Developer',
            'crebo' => '25604',
            'blokken_per_jaar' => 2,
        ]);

        $c->blok = Blok::forceCreate([
            'opleiding_id' => $c->opleiding->id,
            'eigenaar_id' => $c->user->id,
            'naam' => 'Blok A',
            'volgorde' => 1,
        ]);

        $c->cohort = Cohort::forceCreate([
            'opleiding_id' => $c->opleiding->id,
            'naam' => 'C25 (4jr-sep)',
            'datum_start' => '2025-08-01',
            'datum_eind' => '2029-07-31',
        ]);

        // The "current" uitvoer: matches the fake weeks API and runs today.
        $c->uitvoer = Uitvoer::forceCreate([
            'blok_id' => $c->blok->id,
            'datum_start' => now()->subMonth()->toDateString(),
            'datum_eind' => now()->addMonths(3)->toDateString(),
            'schooljaar' => TestCase::FAKE_SCHOOLJAAR,
            'blok_in_schooljaar' => TestCase::FAKE_SEMESTER,
            'points' => 30,
            'weeks' => 16,
        ]);
        $c->cohort->uitvoeren()->attach($c->uitvoer);

        $c->vak = Vak::forceCreate([
            'opleiding_id' => $c->opleiding->id,
            'naam' => 'PRG',
            'omschrijving' => 'Programmeren',
            'volgorde' => 1,
        ]);

        $c->vakInUitvoer = VakInUitvoer::forceCreate([
            'vak_id' => $c->vak->id,
            'uitvoer_id' => $c->uitvoer->id,
            'points' => 30,
            'bpoints' => 'Beoordeling op basis van feedbackmomenten',
        ]);

        $c->leerlijn = Leerlijn::forceCreate([
            'opleiding_id' => $c->opleiding->id,
            'eigenaar_id' => $c->user->id,
            'naam' => 'WEB',
            'color' => '#336699',
        ]);

        $c->module = Module::forceCreate([
            'leerlijn_id' => $c->leerlijn->id,
            'naam' => 'WEB-I',
            'omschrijving' => 'Introductie web',
        ]);

        $c->versie = ModuleVersie::forceCreate([
            'module_id' => $c->module->id,
            'versie' => 1,
            'hoofdauteur_id' => $c->user->id,
        ]);

        $c->vakInUitvoer->modules()->attach($c->versie, ['week_start' => 1, 'week_eind' => 8]);

        $c->feedbackmoment = Feedbackmoment::forceCreate([
            'code' => 'FABC',
            'naam' => 'Eerste website',
            'points' => 3,
            'cesuur' => 70,
            'checks' => 'HTML valideert',
        ]);
        $c->versie->feedbackmomenten()->attach($c->feedbackmoment, ['week' => 4]);

        return $c;
    }
}
