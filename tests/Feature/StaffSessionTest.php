<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

test('an administrator can sign in and sign out', function () {
    $admin = User::factory()->admin()->create();

    $this->post(route('login.store'), ['email' => strtoupper($admin->email), 'password' => 'password'])
        ->assertRedirectToRoute('classes.index');
    $this->assertAuthenticatedAs($admin);

    $this->post(route('logout'))->assertRedirectToRoute('login');
    $this->assertGuest();
});

test('an ordinary account cannot sign in as an administrator', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
    $this->assertGuest();
});

test('failed sign in attempts are rate limited per email and network address', function () {
    $credentials = ['email' => 'admin@example.test', 'password' => 'incorrect'];

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), $credentials)
            ->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), $credentials)->assertTooManyRequests();
    $this->assertGuest();
});

test('the provisioning command saves an admin with a hashed password', function () {
    $password = 'example-test-password';

    $this->artisan('qruzz:create-admin', ['email' => 'ADMIN@example.test', 'name' => 'Admin Demo'])
        ->expectsQuestion('Password (at least 12 characters)', $password)
        ->expectsQuestion('Confirm password', $password)
        ->assertSuccessful();

    $admin = User::where('email', 'admin@example.test')->sole();
    expect($admin->is_admin)->toBeTrue();
    expect(Hash::check($password, $admin->password))->toBeTrue();
});

test('the provisioning command accepts an inline password without prompting', function () {
    $password = 'example-test-password';

    $this->artisan('qruzz:create-admin', [
        'email' => 'admin@example.test',
        'name' => 'Admin Demo',
        'password' => $password,
        '--no-interaction' => true,
    ])->assertSuccessful();

    $admin = User::where('email', 'admin@example.test')->sole();
    expect($admin->is_admin)->toBeTrue();
    expect(Hash::check($password, $admin->password))->toBeTrue();
});
