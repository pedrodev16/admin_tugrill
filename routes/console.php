<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
Artisan::command('admin:create {email}', function () {
    $email = $this->argument('email');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $this->error('Correo inválido.'); return 1; }
    if (User::where('email', $email)->exists()) { $this->error('El usuario ya existe.'); return 1; }
    $password = $this->secret('Contraseña (mínimo 8 caracteres)');
    if (strlen($password ?? '') < 8) { $this->error('Contraseña demasiado corta.'); return 1; }
    User::create(['name' => 'Administrador', 'email' => $email, 'password' => Hash::make($password)]);
    $this->info('Administrador creado.');
    return 0;
});
