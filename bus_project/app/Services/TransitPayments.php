<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\TransitAccount;
use App\Models\TransitEntry;
use App\Models\User;
use App\Models\Voyage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransitPayments
{
    public function account(User $user): TransitAccount
    {
        return TransitAccount::firstOrCreate(['user_id' => $user->id], [
            'uid' => strtoupper(bin2hex(random_bytes(7))),
            'bank' => config('transit.opening_bank'),
        ]);
    }

    public function checkout(User $user, Reservation $reservation, string $method): void
    {
        $account = $this->account($user);
        DB::transaction(function () use ($user, $account, $reservation, $method) {
            // Match the locking order used by VoyageOrderController::cancel.
            $trip = Voyage::lockForUpdate()->findOrFail($reservation->voyage_id);
            $booking = Reservation::lockForUpdate()->findOrFail($reservation->id);
            abort_unless($booking->user_id === $user->id, 403);
            if ($booking->statut === 'confirmee' && $booking->paiement()->exists()) {
                return;
            }
            $departure = $booking->departArret?->date_heure;
            if ($booking->statut !== 'en_attente' || $trip->statut !== 'programme' || ! $departure?->isFuture()) {
                $this->deny('Cette réservation ne peut plus être réglée.');
            }

            $card = TransitAccount::lockForUpdate()->findOrFail($account->id);
            $amount = (int) round($booking->montant_total * 100);
            if ($amount < 1 || ! in_array($method, ['bank', 'card', 'student'], true)) {
                $this->deny('Paiement non disponible.');
            }
            if ($method === 'student') {
                if ($booking->nombre_places !== 1 || ! $card->active() || $card->expires_at->lte($departure)) {
                    $this->deny('Le forfait doit couvrir le départ et une seule place.');
                }
                $amount = 0;
            }

            $ref = (string) Str::uuid();
            $this->record($card, 'booking_'.$method, $ref,
                $method === 'bank' ? -$amount : 0, $method === 'card' ? -$amount : 0);
            $booking->paiement()->create([
                'montant' => $amount / 100, 'methode' => $method,
                'statut' => 'paye', 'reference_transaction' => $ref,
            ]);
            $booking->billet()->create(['code_unique' => (string) Str::uuid(), 'statut' => 'valide']);
            $booking->update(['statut' => 'confirmee']);
        }, 3);
    }

    public function renew(TransitAccount $account): void
    {
        DB::transaction(function () use ($account) {
            $card = TransitAccount::lockForUpdate()->findOrFail($account->id);
            if (! $card->renew || $card->active()) {
                return;
            }

            if ($card->bank < config('transit.monthly')) {
                $card->renew = false;
                $this->record($card, 'failed', Str::uuid()->toString());

                return;
            }

            $this->subscribe($card, 'renewal', Str::uuid()->toString());
        }, 3);
    }

    public function apply(TransitAccount $account, string $action, string $reference, int $amount = 0, ?string $uid = null): TransitEntry
    {
        // Keep an overdue renewal independent from a subsequent failed ride.
        if ($action === 'tap' && $account->renew && ! $account->active()) {
            $this->renew($account);
        }

        return DB::transaction(function () use ($account, $action, $reference, $amount, $uid) {
            $card = TransitAccount::lockForUpdate()->findOrFail($account->id);
            if ($action === 'tap' && $uid !== null && $card->uid !== $uid) {
                $this->deny('Carte inconnue.');
            }

            $previous = TransitEntry::whereReference($reference)->first();
            if ($previous) {
                if ($previous->account_id === $card->id && ($action !== 'credit' || $previous->card_delta === $amount) &&
                    ($previous->kind === $action ||
                    ($action === 'tap' && in_array($previous->kind, ['ride', 'included'])))) {
                    return $previous;
                }
                $this->deny('Référence déjà utilisée.');
            }

            switch ($action) {
                case 'credit':
                    if ($amount < 100 || $amount > 50000) {
                        $this->deny('Recharge entre 1 et 500 DH.');
                    }

                    return $this->record($card, 'credit', $reference, -$amount, $amount);
                case 'pass':
                    if ($card->active()) {
                        $this->deny('Votre forfait est déjà actif.');
                    }

                    return $this->subscribe($card, 'pass', $reference);
                case 'cancel':
                    if (! $card->renew) {
                        $this->deny('Renouvellement déjà désactivé.');
                    }
                    $card->renew = false;

                    return $this->record($card, 'cancel', $reference);
                case 'link':
                    if (! $uid || TransitAccount::whereUid($uid)->exists()) {
                        $this->deny('Cette carte est déjà associée.');
                    }
                    $card->uid = $uid;

                    return $this->record($card, 'link', $reference);
                case 'tap':
                    if ($card->last_tap?->gt(now()->subSeconds(10))) {
                        $this->deny('Carte déjà validée. Patientez 10 secondes.');
                    }
                    $card->last_tap = now();
                    if ($card->active()) {
                        return $this->record($card, 'included', $reference);
                    }

                    return $this->record($card, 'ride', $reference, 0, -config('transit.fare'));
                default:
                    $this->deny('Opération inconnue.');
            }
        }, 3);
    }

    private function subscribe(TransitAccount $card, string $kind, string $reference): TransitEntry
    {
        $card->expires_at = now()->addMonthNoOverflow();
        $card->renew = true;

        return $this->record($card, $kind, $reference, -config('transit.monthly'));
    }

    private function record(TransitAccount $card, string $kind, string $reference, int $bank = 0, int $balance = 0): TransitEntry
    {
        if ($card->bank + $bank < 0) {
            $this->deny('Solde bancaire fictif insuffisant.');
        }
        if ($card->balance + $balance < 0) {
            $this->deny('Solde transport insuffisant. Rechargez votre carte.');
        }

        $card->bank += $bank;
        $card->balance += $balance;
        $card->save();

        return $card->entries()->create([
            'kind' => $kind, 'reference' => $reference,
            'bank_delta' => $bank, 'card_delta' => $balance,
            'bank_after' => $card->bank, 'card_after' => $card->balance,
        ]);
    }

    private function deny(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
