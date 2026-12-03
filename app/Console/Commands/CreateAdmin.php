<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateAdmin extends Command
{
    protected $signature = 'qruzz:create-admin {email} {name} {password?}';

    protected $description = 'Create a QRuzz administrator with an optional password argument';

    public function handle(): int
    {
        $inlinePassword = $this->argument('password');

        if ($inlinePassword === null && ! $this->input->isInteractive()) {
            $this->error('Run this command interactively to enter the password privately.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'email' => Str::lower(trim($this->argument('email'))),
            'name' => trim($this->argument('name')),
        ], [
            'email' => ['required', 'email', 'max:255', Rule::unique('users')],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $password = $inlinePassword ?? $this->secret('Password (at least 12 characters)', fallback: false);

        if (! is_string($password) || Str::length($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('Use a password with at least 12 characters and at most 72 bytes.');

            return self::FAILURE;
        }

        if ($inlinePassword === null && $password !== $this->secret('Confirm password', fallback: false)) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        try {
            $user = new User([...$validator->validated(), 'password' => $password]);
            $user->is_admin = true;
            $user->save();
        } catch (UniqueConstraintViolationException) {
            $this->error('This email is already in use.');

            return self::FAILURE;
        }

        $this->info('QRuzz administrator created.');

        return self::SUCCESS;
    }
}
