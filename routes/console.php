<?php

use App\Models\User;
use App\Rules\PasswordBytes;
use App\Support\Hospital;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('hospital:verify-database', function () {
    $connection = DB::connection();
    $expected = Hospital::expectedDatabaseName();
    if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== $expected) {
        $this->error("Expected the dedicated MySQL database {$expected}.");

        return 1;
    }
    $actual = $connection->selectOne('SELECT DATABASE() AS current_db, VERSION() AS server_version, @@port AS server_port');
    if ($actual->current_db !== $expected) {
        $this->error('The connected schema failed verification.');

        return 1;
    }
    $this->info("Verified MySQL {$actual->server_version}, port {$actual->server_port}, schema {$actual->current_db}.");

    return 0;
})->purpose('Check the active database before migration');

Artisan::command('hospital:create-admin {email} {--name=Hospital Administrator}', function (string $email) {
    $password = $this->secret('Choose a password of at least 12 characters');
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(['email' => $email, 'name' => $this->option('name'), 'password' => $password,
        'password_confirmation' => $confirmation], [
            'email' => 'required|email|max:190|unique:users,email',
            'name' => 'required|string|max:150', 'password' => ['required', 'confirmed', Password::min(12), new PasswordBytes],
        ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }
    DB::transaction(function () use ($email, $password) {
        $user = User::create(['name' => $this->option('name'), 'email' => $email, 'password' => $password,
            'role' => 'administrator', 'active' => true]);
        Hospital::audit('administrator.bootstrapped', $user);
    });
    $this->info('Administrator account created.');

    return 0;
})->purpose('Create an administrator interactively without a default password');
