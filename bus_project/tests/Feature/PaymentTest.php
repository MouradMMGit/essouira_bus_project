<?php

namespace Tests\Feature;

use App\Actions\Fortify\CreateNewUser;
use App\Models\Reservation;
use App\Models\TransitAccount;
use App\Models\TransitEntry;
use App\Models\User;
use App\Models\Voyage;
use Database\Seeders\DemoTransportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->get('/payment')->assertOk()->assertSee('Mon espace transport');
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

    public function test_pass_and_wallet_are_integrated_with_orders(): void
    {
        $this->seed(DemoTransportSeeder::class);
        $card = $this->client();
        $this->pay('pass')->assertSessionHasNoErrors();
        $this->pay('credit', 50)->assertSessionHasNoErrors();
        $single = $this->book();
        $this->post(route('payment.checkout', $single), ['method' => 'student'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('paiements', ['reservation_id' => $single->id, 'montant' => 0]);
        $group = $this->book(2);
        $this->post(route('payment.checkout', $group), ['method' => 'student'])->assertSessionHasErrors('payment');
        $this->post(route('payment.checkout', $group), ['method' => 'card'])->assertSessionHasNoErrors();
        $this->assertSame(4000, $card->refresh()->balance);
        $this->assertSame(35000, $card->bank);
        $cancelled = $this->book();
        $this->delete(route('reservations.cancel', $cancelled))->assertRedirect();
        $this->post(route('payment.checkout', $cancelled), ['method' => 'bank'])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('billets', 2);
    }

    public function test_wallet_transfers_and_duplicate_protection(): void
    {
        $card = $this->client();
        $this->pay('tap')->assertSessionHasErrors();
        $this->pay('credit', -100)->assertSessionHasErrors();
        $ref = (string) Str::uuid();
        $this->pay('credit', 50, $ref)->assertSessionHasNoErrors();
        $this->pay('credit', 50, $ref)->assertSessionHasNoErrors();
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

    public function test_student_renewal_included_rides_and_cancellation(): void
    {
        $card = $this->client();
        $this->pay('pass')->assertSessionHasNoErrors();
        $this->pay('pass')->assertSessionHasErrors();
        $this->pay('tap')->assertSessionHasNoErrors();
        $this->assertSame(40000, $card->refresh()->bank);
        $this->assertSame('included', TransitEntry::latest('id')->first()->kind);
        $this->travelTo($card->expires_at->copy()->addSecond());
        $this->artisan('transit:renew')->assertSuccessful();
        $this->artisan('transit:renew')->assertSuccessful();
        $this->assertSame(30000, $card->refresh()->bank);
        $this->pay('cancel')->assertSessionHasNoErrors();
        $this->assertTrue($card->refresh()->active());
        $this->travelTo($card->expires_at->copy()->addSecond());
        $this->artisan('transit:renew')->assertSuccessful();
        $this->assertFalse($card->refresh()->active());
        $this->assertSame(30000, $card->bank);
    }

    public function test_low_bank_balance_stops_renewal(): void
    {
        $card = $this->client();
        $this->pay('credit', 400);
        $this->pay('pass')->assertSessionHasNoErrors();
        $this->travel(32)->days();
        $this->artisan('transit:renew')->assertSuccessful();
        $this->assertFalse($card->refresh()->renew);
        $this->assertSame(0, $card->bank);
        $this->assertSame(40000, $card->balance);
        $this->assertDatabaseHas('transit_entries', ['kind' => 'failed']);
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
        $this->postJson('/payment/nfc', $payload)->assertOk()->assertJsonPath('balance_centimes', 500);
        $this->postJson('/payment/nfc', $payload)->assertOk();
        $this->assertSame(500, $card->refresh()->balance);
    }
}
