<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Events\Notifier;
use App\Listeners\SendOtpListener;
use App\Services\Api\AuthService;
use App\Services\Global\OtpService;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OtpEventTest extends TestCase
{
    use RefreshDatabase;

    protected AuthService $authService;
    protected $otpServiceMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->otpServiceMock = $this->mock(OtpService::class);
        $this->otpServiceMock->shouldReceive('generate')->andReturn('123456');

        $this->authService = app(AuthService::class);
    }

    public function test_register_dispatches_otp_event()
    {
        Event::fake([Notifier::class]);

        $data = [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password',
        ];

        $this->authService->register($data);

        Event::assertDispatched(Notifier::class, function ($event) use ($data) {
            return $event->user->email === $data['email'] && $event->code === '123456';
        });
    }

    public function test_forgot_password_dispatches_otp_event()
    {
        Event::fake([Notifier::class]);

        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->authService->forgotPassword($user->email);

        Event::assertDispatched(Notifier::class, function ($event) use ($user) {
            return $event->user->id === $user->id && $event->code === '123456';
        });
    }

    public function test_listener_is_attached_to_event()
    {
        // This tests if the listener is actually registered for the event.
        // We cannot use Event::fake() for this check usually if we want to check real registration.
        // But Laravel's Event::fake() replaces the dispatcher.
        // To check listener mapping without faking, we can inspect the dispatcher.

        // However, a simpler way in integration tests:
        Event::fake([Notifier::class]);
        Event::assertListening(Notifier::class, SendOtpListener::class);
    }

    public function test_listener_sends_email_via_decorator()
    {
        \Illuminate\Support\Facades\Mail::fake();
        Event::fake([Notifier::class]);

        $user = User::factory()->create();
        $code = '123456';

        $listener = new SendOtpListener();
        $event = new Notifier($user, $code);

        $listener->handle($event);

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\OtpMail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }
}
