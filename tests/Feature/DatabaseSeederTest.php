<?php

namespace Tests\Feature;

use App\Models\Opleiding;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The seeder exercises every factory and most relations, and it is what
 * developers use locally, so it must keep working.
 */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_runs_and_seeded_pages_render(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('opleidingen', 1);
        $this->assertDatabaseCount('cohorten', 5);
        $this->assertDatabaseCount('uitvoeren', 40);

        $user = User::findOrFail('br10');
        $opleiding = Opleiding::firstOrFail();

        $this->actingAs($user);
        $this->get(route('opleidingen.show', $opleiding))->assertOk();
        $this->get(route('opleidingen.cohorten', $opleiding))->assertOk();
        $this->get(route('opleidingen.uitvoeren.show', [$opleiding, $opleiding->uitvoeren()->first()]))->assertOk();
    }
}
