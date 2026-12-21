<?php

namespace Tests\Feature;

use App\Actions\Fortify\CreateNewUser;
use App\Models\Reservation;
use App\Models\TransitAccount;
use App\Models\User;
use App\Models\Voyage;
use Database\Seeders\DemoTransportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function client(): TransitAccount
    {
        $this->actingAs(User::factory()->create())->get('/payment')->assertOk();

        return TransitAccount::firstOrFail();
    }

    private function pay(string $action, int $amount = 0, ?string $ref = null)
    {
        return $this->post('/payment', ['action' => $action, 'amount' => $amount, 'reference' => $ref ?? (string) Str::uuid()]);
    }

    public function test_login_preserves_the_team_home_and_payment_navigation(): void
    {
        $user = User::factory()->create(['password' => 'TestingPassword!']);
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $user->email, 'password' => 'TestingPassword!'])
            ->assertRedirect('/home');
        $this->get('/home')->assertRedirect(route('home'));
        $this->get('/')->assertOk()->assertSee(route('payment.index'));
        $this->get('/payment')
            ->assertOk()
            ->assertSee('Mon espace transport')
            ->assertSee('payment-navigation', false)
            ->assertSee('payment-footer-navigation', false)
            ->assertSee('5 DH par trajet');
    }

    public function test_unverified_users_can_access_payment_in_testing(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/payment')
            ->assertOk()
            ->assertSee('Mon espace transport');
    }

    public function test_local_signups_are_verified_for_payment_testing(): void
    {
        app()->detectEnvironment(fn (): string => 'local');

        $user = app(CreateNewUser::class)->create([
            'name' => 'Local Tester',
            'email' => 'local-tester@example.test',
            'password' => 'TestingPassword!',
            'password_confirmation' => 'TestingPassword!',
        ]);

        $this->assertTrue($user->hasVerifiedEmail());
    }

    public function test_demo_profiles_require_separate_local_passwords(): void
    {
        app()->detectEnvironment(fn (): string => 'local');
        config([
            'app.demo_admin_password' => null,
            'app.demo_client_password' => null,
        ]);

        $this->artisan('transit:demo')
            ->expectsOutput('Configurez DEMO_ADMIN_PASSWORD et DEMO_CLIENT_PASSWORD dans .env local (12 caractères minimum chacun).')
            ->assertExitCode(1);
        $this->assertDatabaseMissing('users', ['email' => 'admin@bus.test']);

        $adminPassword = 'LocalAdminSecret2026!';
        $clientPassword = 'LocalClientSecret2026!';
        config([
            'app.demo_admin_password' => $adminPassword,
            'app.demo_client_password' => $clientPassword,
        ]);

        $this->artisan('transit:demo')->assertExitCode(0);

        $admin = User::whereEmail('admin@bus.test')->firstOrFail();
        $client = User::whereEmail('client@bus.test')->firstOrFail();
        $this->assertTrue(Hash::check($adminPassword, $admin->password));
        $this->assertTrue(Hash::check($clientPassword, $client->password));
        $this->assertFalse(Hash::check($adminPassword, $client->password));
    }

    private function book(int $seats = 1): Reservation
    {
        $trip = Voyage::with('arrets')->firstOrFail();
        $this->post(route('orders.store', $trip), [
            'depart_arret_id' => $trip->arrets[0]->id,
            'arrivee_arret_id' => $trip->arrets[1]->id,
            'nombre_places' => $seats,
        ])->assertSessionHasNoErrors()->assertRedirect();

        return Reservation::latest('id')->firstOrFail();
    }

    public function test_order_payment_uses_server_price_and_issues_one_ticket(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $card = $this->client();
        $booking = $this->book(2);
        $url = route('payment.checkout', $booking);
        $this->actingAs(User::factory()->create())->post($url, ['method' => 'bank'])->assertForbidden();
        $this->actingAs($card->user)->get('/payment')->assertSee('Régler');
        $this->post($url, ['method' => 'card'])->assertSessionHasErrors('payment');
        $this->assertSame('en_attente', $booking->refresh()->statut);
        $this->assertDatabaseCount('billets', 0);
        foreach ([1, 2] as $attempt) {
            $this->post($url, ['method' => 'bank', 'amount' => 1])
                ->assertRedirect(route('reservations.show', $booking));
        }
        $this->assertSame(49000, $card->refresh()->bank);
        $this->assertSame('confirmee', $booking->refresh()->statut);
        $this->assertDatabaseCount('billets', 1);
        $this->assertDatabaseCount('paiements', 1);
        $this->assertDatabaseCount('transit_entries', 1);
        $this->get(route('reservations.show', $booking))->assertOk()->assertSee($booking->billet->code_unique);
        $this->get('/payment')->assertOk()->assertSee('Voir le billet');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/payment/admin')
            ->assertOk()->assertSee('Billet · banque')->assertSee('+10 DH');
    }

    public function test_wallet_and_card_payments_are_integrated_with_orders(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $card = $this->client();
        $this->pay('credit', 50)->assertSessionHasNoErrors();
        $single = $this->book();
        $this->post(route('payment.checkout', $single), ['method' => 'card'])->assertSessionHasNoErrors();
        $group = $this->book(2);
        $this->post(route('payment.checkout', $group), ['method' => 'card'])->assertSessionHasNoErrors();
        $this->assertSame(3500, $card->refresh()->balance);
        $this->assertSame(45000, $card->bank);
        $cancelled = $this->book();
        $this->delete(route('reservations.cancel', $cancelled))->assertRedirect();
        $this->post(route('payment.checkout', $cancelled), ['method' => 'bank'])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('billets', 2);
    }

    public function test_student_passes_are_not_offered_or_accepted(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $this->client();
        $this->get('/payment')->assertDontSee('Forfait étudiant');
        $booking = $this->book();

        $this->get(route('reservations.show', $booking))
            ->assertOk()
            ->assertDontSee('Forfait étudiant');
        $this->pay('pass')->assertSessionHasErrors('action');
        $this->post(route('payment.checkout', $booking), ['method' => 'student'])
            ->assertSessionHasErrors('method');
    }

    public function test_wallet_transfers_and_duplicate_protection(): void
    {
        $card = $this->client();
        $this->get('/payment')->assertSee('Solde insuffisant')->assertSee('Recharger la carte');
        $this->pay('tap')->assertSessionHasErrors();
        $this->pay('credit', -100)->assertSessionHasErrors();
        $ref = (string) Str::uuid();
        $this->pay('credit', 50, $ref)->assertSessionHasNoErrors();
        $this->pay('credit', 50, $ref)->assertSessionHasNoErrors();
        $this->get('/payment')->assertSee('Simuler une validation NFC');
        $this->pay('tap')->assertSessionHasNoErrors();
        $this->pay('tap')->assertSessionHasErrors();
        $this->assertSame(45000, $card->refresh()->bank);
        $this->assertSame(4500, $card->balance);
        $this->assertDatabaseCount('transit_entries', 2);
        $this->get('/payment/admin')->assertForbidden();
        $this->post('/payment/admin/link')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/payment/admin')->assertOk()->assertSee('+50 DH');
        $this->actingAs(User::factory()->create())->get('/payment')->assertDontSee($card->uid)->assertDontSee('Trajet payé');
    }

    public function test_reader_requires_a_secret_and_uses_the_linked_card(): void
    {
        config(['transit.reader_token' => 'test-token']);
        $card = $this->client();
        $this->pay('credit', 10);
        $payload = ['uid' => '04AB92CD', 'reference' => (string) Str::uuid()];
        $this->postJson('/payment/nfc', $payload)->assertUnauthorized();
        $this->withToken('test-token')->postJson('/payment/nfc', $payload)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post('/payment/admin/link', ['account' => $card->id, 'uid' => '04ab92cd', 'reference' => (string) Str::uuid()])
            ->assertSessionHasNoErrors();
        $this->postJson('/payment/nfc', $payload)
            ->assertOk()
            ->assertJsonPath('debited_centimes', 500)
            ->assertJsonPath('balance_centimes', 500);
        $this->postJson('/payment/nfc', $payload)->assertOk();
        $this->assertSame(500, $card->refresh()->balance);
    }
}
