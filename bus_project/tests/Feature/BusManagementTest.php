<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_bus(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->get(route('admin.buses.create'))
            ->assertOk()
            ->assertSee('Nombre de sièges');

        $this->post(route('admin.buses.store'), [
            'immatriculation' => '12345-A-6',
            'capacite' => 40,
            'categorie' => 'Confort',
        ])
            ->assertRedirect(route('admin.buses.index'));

        $this->assertDatabaseHas('bus', [
            'immatriculation' => '12345-A-6',
            'capacite' => 40,
            'categorie' => 'Confort',
        ]);
    }

    public function test_admin_can_open_the_itinerary_form_for_a_voyage(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        Bus::create([
            'immatriculation' => 'FORM-1',
            'capacite' => 40,
            'categorie' => 'Confort',
        ]);

        $this->actingAs($admin)
            ->get(route('voyages.create'))
            ->assertOk()
            ->assertSee('Horaires et arrêts');
    }

    public function test_non_admin_cannot_manage_buses(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.buses.index'))
            ->assertForbidden();
    }

    public function test_admin_can_be_provisioned_from_the_command_line(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:make-user-admin', ['email' => $user->email])
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
    }
}
