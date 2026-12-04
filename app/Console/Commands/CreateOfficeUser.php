<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AccountAccess;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('office:create {email} {--name=Office administrator} {--username=} {--local-demo : Generate a password for a local demo account}
    {--password-from-env : Read the password from OFFICE_ADMIN_PASSWORD and skip an existing account}')]
#[Description('Create a fresh office administrator through the server console')]
class CreateOfficeUser extends Command
{
    public function handle(AccountAccess $access): int
    {
        if ($this->option('local-demo') && ! app()->environment('local')) {
            $this->error('Demo office accounts are enabled for local development only.');

            return self::FAILURE;
        }
        $demo = (bool) $this->option('local-demo');
        if ($this->option('password-from-env')) {
            if (User::query()->where('email', strtolower(trim($this->argument('email'))))->exists()) {
                $this->info('Office account already exists; nothing changed.');

                return self::SUCCESS;
            }
            $password = (string) env('OFFICE_ADMIN_PASSWORD');
        } else {
            $password = $demo ? Str::password(24, symbols: false) : $this->secret('New administrator password');
        }
        $validator = Validator::make([
            'email' => strtolower(trim($this->argument('email'))),
            'name' => $this->option('name'),
            'username' => $this->option('username') ? strtolower($this->option('username')) : null,
            'password' => $password,
        ], [
            'email' => ['required', 'email', 'max:254', 'unique:users'],
            'name' => ['required', 'string', 'max:160'],
            'username' => ['nullable', 'regex:/^[a-z][a-z0-9._-]{2,39}$/D', 'unique:users'],
            'password' => ['required', Password::min(12)->max(72)],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        $roleId = DB::table('roles')->where('code', 'admin')->value('id');
        if (! $roleId) {
            $this->error('Run the application database seeder first.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($validator, $roleId, $access): void {
            $account = User::create($validator->validated());
            DB::table('role_user')->insert(['user_id' => $account->id, 'role_id' => $roleId]);
            $access->audit('office.account_provisioned', subject: $account);
        });
        $this->info('Office account created. Enrol the authenticator on first sign-in.');
        if ($demo) {
            $this->line('Local demo password: '.$password);
        }

        return self::SUCCESS;
    }
}
