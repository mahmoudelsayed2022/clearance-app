<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Access;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first System Administrator on a fresh server (demo users are
 * never seeded in production). Running it again for an existing e-mail
 * resets that user's password and gives them the admin role.
 */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {--name= : Full name} {--email= : Login e-mail} {--password= : Leave out to be asked (hidden)}';

    protected $description = 'Create or reset a System Administrator account';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Full name', 'System Administrator');
        $email = $this->option('email') ?: $this->ask('E-mail');
        $password = $this->option('password') ?: $this->secret('Password (at least 8 characters)');

        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', Password::min(8)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $existed = $user->exists;
        $user->forceFill(['name' => $name, 'password' => Hash::make($password), 'is_active' => true])->save();
        $user->assignRole(Access::ROLE_ADMIN);

        $this->info(($existed ? 'Updated' : 'Created')." administrator {$email}. Sign in at ".url('/login'));

        return self::SUCCESS;
    }
}
