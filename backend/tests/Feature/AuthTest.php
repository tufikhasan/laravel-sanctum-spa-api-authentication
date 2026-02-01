<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_is_created_unverified_during_registration(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'shop_name' => 'Test Shop',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'OTP sent successfully to your email.']);

        $user = User::where('email', 'test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('otp_verifications', ['email' => 'test@example.com']);
    }

    public function test_user_can_verify_otp_for_registration(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Test User',
            'shop_name' => 'Test Shop',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $otp = DB::table('otp_verifications')->where('email', 'test@example.com')->first();

        $response = $this->postJson('/api/verify-otp', [
            'email' => 'test@example.com',
            'code' => $otp->code,
            'type' => 'registration',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email'],
                'access_token',
                'token_type',
            ]);

        $user = User::where('email', 'test@example.com')->first();
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_user_cannot_login_without_verification(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Test User',
            'shop_name' => 'Test Shop',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_reset_password_via_otp(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => bcrypt('oldpassword'),
            'email_verified_at' => now(),
        ]);

        $this->postJson('/api/forgot-password', ['email' => 'reset@example.com']);

        $otp = DB::table('otp_verifications')->where('email', 'reset@example.com')->first();

        $response = $this->postJson('/api/reset-password', [
            'email' => 'reset@example.com',
            'code' => $otp->code,
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Password reset successfully']);

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newpassword', $user->fresh()->password));
    }
}
