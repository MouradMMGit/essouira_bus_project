<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\TransitAccount;
use App\Models\TransitEntry;
use App\Services\TransitPayments;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    private const UID = ['required', 'string', 'regex:/\A(?:[0-9a-f]{8}|[0-9a-f]{14}|[0-9a-f]{20})\z/i'];

    public function __construct(private TransitPayments $payments) {}

    public function index(Request $request)
    {
        if ($request->user()->role === 'admin') {
            return redirect()->route('payment.admin');
        }
        $account = $this->payments->account($request->user());

        return view('payment.index', [
            'account' => $account,
            'bookings' => $request->user()->reservations()->with(['departArret', 'arriveeArret'])
                ->whereIn('statut', ['en_attente', 'confirmee'])->latest('id')->limit(10)->get(),
            'entries' => $account->entries()->latest('id')->paginate(10),
        ]);
    }

    public function checkout(Request $request, Reservation $reservation)
    {
        $user = $request->user();
        abort_unless($user->role === 'client' && $reservation->user_id === $user->id, 403);
        $data = $request->validate(['method' => ['required', Rule::in(['bank', 'card', 'student'])]]);
        $this->payments->checkout($user, $reservation, $data['method']);

        return redirect()->route('reservations.show', $reservation);
    }

    public function pay(Request $request)
    {
        abort_unless($request->user()->role === 'client', 403);
        $data = $request->validate([
            'action' => ['required', Rule::in(['credit', 'pass', 'tap', 'cancel'])],
            'reference' => ['required', 'uuid'],
            'amount' => ['exclude_unless:action,credit', 'required', 'integer', 'between:1,500'],
        ]);
        $entry = $this->payments->apply(
            $this->payments->account($request->user()), $data['action'],
            $data['reference'], ($data['amount'] ?? 0) * 100
        );

        return redirect()->route('payment.index')->with('receipt', $entry);
    }

    public function admin(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        return view('payment.admin', [
            'accounts' => TransitAccount::with('user')->get(),
            'entries' => TransitEntry::with('account.user')->latest('id')->paginate(15),
            'income' => -TransitEntry::sum('bank_delta'),
            'rides' => TransitEntry::whereIn('kind', ['ride', 'included'])->count(),
            'passes' => TransitAccount::where('expires_at', '>', now())->count(),
        ]);
    }

    public function link(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'account' => ['required', 'integer', 'exists:transit_accounts,id'],
            'uid' => self::UID,
            'reference' => ['required', 'uuid'],
        ]);
        $entry = $this->payments->apply(TransitAccount::findOrFail($data['account']),
            'link', $data['reference'], uid: strtoupper($data['uid']));

        return redirect()->route('payment.admin')->with('receipt', $entry);
    }

    public function scan(Request $request)
    {
        $token = config('transit.reader_token');
        if (! $token || ! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Lecteur non autorisé'], 401);
        }
        $request->headers->set('Accept', 'application/json');
        $data = $request->validate(['uid' => self::UID, 'reference' => ['required', 'uuid']]);
        $uid = strtoupper($data['uid']);
        $card = TransitAccount::whereUid($uid)->first();
        if (! $card) {
            return response()->json(['message' => 'Carte inconnue'], 404);
        }
        $entry = $this->payments->apply($card, 'tap', $data['reference'], uid: $uid);

        return response()->json([
            'message' => TransitEntry::LABELS[$entry->kind],
            'debited_centimes' => -$entry->card_delta,
            'balance_centimes' => $entry->card_after,
            'reference' => $entry->reference,
        ]);
    }
}
