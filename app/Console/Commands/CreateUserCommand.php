<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\Console\Output\OutputInterface;

class CreateUserCommand extends Command
{
    protected $signature = 'create:user
        {--email= : E-mail address used to log in}
        {--name= : Full name}
        {--phone= : Phone number}
        {--role=1 : 1 = user, 2 = manager, 3 = admin}';

    protected $description = 'Create a new borrowit user.';

    public function handle(): int
    {
        $data = [
            'email' => $this->option('email') ?: $this->ask('Please enter an email address'),
            'name' => $this->option('name') ?: $this->ask('Please enter a name'),
            'phone' => $this->option('phone') ?: $this->ask('Please enter a phone number'),
            'role' => $this->option('role'),
        ];

        // Same rules as the registration, but without the email domain restriction.
        $rules = [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:8', 'max:255'],
            'role' => ['required', 'integer', Rule::enum(UserRole::class)],
        ];

        if (!$this->isValid($data, $rules)) {
            return self::FAILURE;
        }

        // The password is deliberately not an option, it would end up in the shell history.
        $password = $this->secret('Please enter a password (leave empty to generate one)');
        $generated = empty($password);

        if ($generated) {
            $password = Str::password(20);
        } else {
            $passwordData = [
                'password' => $password,
                'password_confirmation' => $this->secret('Please repeat the password'),
            ];

            if (!$this->isValid($passwordData, ['password' => ['string', 'min:8', 'confirmed']])) {
                return self::FAILURE;
            }
        }

        $role = UserRole::from((int) $data['role']);

        $user = new User([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'password' => $password,
        ]);
        $user->email = $data['email'];
        $user->role = $role->value;
        $user->email_verified_at = now();
        $user->save();

        $this->info("Created {$user->email} with role {$role->name}.");

        if ($generated) {
            // Raw output, the password may contain characters of console formatting tags.
            $this->output->writeln('Generated password: ' . $password, OutputInterface::OUTPUT_RAW);
        }

        return self::SUCCESS;
    }

    private function isValid(array $data, array $rules): bool
    {
        $validator = Validator::make($data, $rules);

        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return $validator->passes();
    }
}
