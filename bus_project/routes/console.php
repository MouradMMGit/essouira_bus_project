<?php

use App\Models\TransitAccount;
use App\Models\User;
use App\Services\TransitPayments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('db:seed --class=Database\\Seeders\\DemoTransportSeeder --no-interaction')
    ->dailyAt('00:05')
    ->timezone('Africa/Casablanca')
    ->environments('local');

Artisan::command('transit:renew', function (TransitPayments $payments) {
    TransitAccount::where('renew', true)->where('expires_at', '<=', now())
        ->eachById(fn ($card) => $payments->renew($card));
})->purpose('Renouveler les abonnements étudiants simulés')->everyMinute()->withoutOverlapping();

Artisan::command('transit:demo', function (TransitPayments $payments) {
    if (! app()->environment('local')) {
        $this->error('Environnement local uniquement.');

        return 1;
    }
    foreach (['admin' => 'Administration', 'student' => 'Salma Amrani', 'client' => 'Yassine Alami'] as $profile => $name) {
        $email = $profile.'@bus.test';
        if (User::whereEmail($email)->exists()) {
            $this->line($email.' existe déjà.');

            continue;
        }
        $user = new User(['email' => $email, 'name' => $name, 'password' => 'DemoBus2026!']);
        $user->role = $profile === 'admin' ? 'admin' : 'client';
        $user->email_verified_at = now();
        $user->save();
        if ($user->role === 'client') {
            $payments->account($user);
        }
        $this->info($email.' créé.');
    }
})->purpose('Créer les trois profils locaux de présentation');
