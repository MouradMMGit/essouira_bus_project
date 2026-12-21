<?php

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

Artisan::command('transit:demo', function (TransitPayments $payments) {
    if (! app()->environment('local')) {
        $this->error('Environnement local uniquement.');

        return 1;
    }
    $passwords = [
        'admin' => config('app.demo_admin_password'),
        'client' => config('app.demo_client_password'),
    ];
    foreach ($passwords as $password) {
        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Configurez DEMO_ADMIN_PASSWORD et DEMO_CLIENT_PASSWORD dans .env local (12 caractères minimum chacun).');

            return 1;
        }
    }

    foreach (['admin' => 'Administration', 'client' => 'Yassine Alami'] as $profile => $name) {
        $email = $profile.'@bus.test';
        if (User::whereEmail($email)->exists()) {
            $this->line($email.' existe déjà.');

            continue;
        }
        $user = new User(['email' => $email, 'name' => $name, 'password' => $passwords[$profile]]);
        $user->role = $profile === 'admin' ? 'admin' : 'client';
        $user->email_verified_at = now();
        $user->save();
        if ($user->role === 'client') {
            $payments->account($user);
        }
        $this->info($email.' créé.');
    }
})->purpose('Créer les profils locaux de présentation');
