<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator as ValidatorContract;
use Spatie\Permission\Models\Role;

class CreateAdmin extends Command
{
    protected $signature = 'mumder:create-admin {email : E-posta adresi} {--name= : Görünen ad}';

    protected $description = 'Süper Admin rolüyle bir panel kullanıcısı oluşturur';

    public function handle(): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Ad Soyad'));

        // Check the cheap fields first so a typo in the e-mail does not cost two password prompts.
        $identity = Validator::make(
            ['name' => $name, 'email' => $this->argument('email')],
            ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email']],
        );

        if ($this->failed($identity)) {
            return self::FAILURE;
        }

        $password = (string) $this->secret('Parola');
        $confirmation = (string) $this->secret('Parolayı doğrulayın');

        $credentials = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'confirmed', Password::min(12)]],
        );

        if ($this->failed($credentials)) {
            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => (string) $this->argument('email'), 'password' => $password]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole(Role::findOrCreate(RoleName::SuperAdmin->value, 'web'));

        $this->info("Süper Admin oluşturuldu: {$user->email}");
        $this->line('İlk girişte iki adımlı doğrulamayı kurmanız istenecek.');

        return self::SUCCESS;
    }

    private function failed(ValidatorContract $validator): bool
    {
        if (! $validator->fails()) {
            return false;
        }

        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return true;
    }
}
