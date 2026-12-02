<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_sessions_expire_after_inactivity_and_browser_close_with_secure_cookie_flags(): void
    {
        $this->assertSame(15, config('session.lifetime'));
        $this->assertTrue(config('session.expire_on_close'));
        $this->assertTrue(config('session.encrypt'));
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_vite_stylesheet_is_loaded_on_application_and_auth_pages(): void
    {
        $stylesheet = Vite::asset('resources/css/app.css');

        foreach ([
            route('home'),
            route('login'),
            route('password.request'),
            route('password.reset', ['token' => 'test-token']),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee($stylesheet, false);
        }

        $this->assertFileExists(public_path('css/global-controls.css'));
        $entrypoint = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($entrypoint);
        $this->assertStringContainsString('../../public/css/global-controls.css', $entrypoint);
        $this->assertStringContainsString('../../public/css/fondo-sistema.css', $entrypoint);
        $this->assertStringContainsString('./themes/clasico.css', $entrypoint);

        $styles = file_get_contents(public_path('css/global-controls.css'));

        $this->assertIsString($styles);
        $this->assertStringContainsString('border-radius: 0.5rem', $styles);
        $this->assertStringContainsString(':not([type="checkbox"])', $styles);
    }

    public function test_password_reset_success_message_is_shown_on_the_login_page(): void
    {
        $this->withSession(['status' => 'La contraseña se restableció correctamente.'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('La contraseña se restableció correctamente.');
    }

    public function test_login_page_keeps_password_login_only(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="login"', false)
            ->assertSee('name="password"', false)
            ->assertSee('Nombre de usuario')
            ->assertDontSee('Usuario o correo');
    }

    public function test_login_shows_a_generic_message_for_invalid_or_inactive_credentials(): void
    {
        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login.store'), [
                'login' => 'usuario-inexistente',
                'password' => 'incorrect-password',
            ])
            ->assertOk()
            ->assertSee('No pudimos iniciar sesión.')
            ->assertSee('El usuario y la contraseña no coinciden, o la cuenta no está disponible.');
    }

    public function test_failed_login_lockout_displays_a_clear_temporary_wait_message(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'login' => 'admin',
                'password' => 'incorrect-password',
            ]);
        }

        $this->from(route('login'))
            ->post(route('login.store'), [
                'login' => 'admin',
                'password' => 'incorrect-password',
            ])
            ->assertStatus(429)
            ->assertSee('Hubo varios intentos fallidos. Espera unos minutos antes de volver a intentarlo.');
    }

    public function test_password_reset_request_validation_errors_are_in_spanish(): void
    {
        $this->followingRedirects()
            ->from(route('password.request'))
            ->post(route('password.email'), ['email' => ''])
            ->assertOk()
            ->assertSee('Ingresa el correo asociado a tu cuenta.');
    }

    public function test_seller_login_regenerates_the_session_and_logout_invalidates_it(): void
    {
        $seller = User::factory()->create([
            'rol' => 'Vendedor',
            'password' => 'Vendedor-Seguro-2026-Frase',
        ]);

        $this->get(route('login'))->assertOk();
        $sessionIdBeforeLogin = session()->getId();

        $this->post(route('login.store'), [
            'login' => $seller->username,
            'password' => 'Vendedor-Seguro-2026-Frase',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($seller);
        $this->assertNotSame($sessionIdBeforeLogin, session()->getId());

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_admin_sign_in_does_not_depend_on_external_services(): void
    {
        $admin = User::factory()->create([
            'rol' => 'Administrador',
            'password' => 'Admin-Secure-Phrase-2026',
        ]);

        $this->post(route('login.store'), [
            'login' => $admin->username,
            'password' => 'Admin-Secure-Phrase-2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_uses_username_and_ignores_the_previous_destination(): void
    {
        $user = User::factory()->create([
            'rol' => 'Administrador',
            'password' => 'Admin-Secure-Phrase-2026',
        ]);

        $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'Admin-Secure-Phrase-2026',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->withSession(['url.intended' => route('solicitudes.index')])
            ->post(route('login.store'), [
                'login' => $user->username,
                'password' => 'Admin-Secure-Phrase-2026',
            ])->assertRedirect(route('dashboard'))
            ->assertSessionMissing('url.intended');

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_seller_cannot_sign_in_with_valid_credentials(): void
    {
        $seller = User::factory()->create([
            'rol' => 'Vendedor',
            'activo' => false,
            'password' => 'Vendedor-Seguro-2026-Frase',
        ]);

        $this->post(route('login.store'), [
            'login' => $seller->username,
            'password' => 'Vendedor-Seguro-2026-Frase',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'login' => 'El usuario y la contraseña no coinciden, o la cuenta no está disponible.',
            ]);

        $this->assertGuest();
    }

    public function test_failed_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'login' => 'admin',
                'password' => 'incorrect-password',
            ])->assertRedirect();
        }

        $this->post(route('login.store'), [
            'login' => 'admin',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_valid_credentials_can_sign_in_during_the_failed_attempt_lockout(): void
    {
        $admin = User::factory()->create([
            'rol' => 'Administrador',
            'password' => 'Admin-Secure-Phrase-2026',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'login' => $admin->username,
                'password' => 'incorrect-password',
            ])->assertRedirect();
        }

        $this->post(route('login.store'), [
            'login' => $admin->username,
            'password' => 'Admin-Secure-Phrase-2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_failed_login_lockout_resets_after_fifteen_minutes(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'login' => 'admin',
                'password' => 'incorrect-password',
            ])->assertRedirect();
        }

        $this->travel(16)->minutes();

        $this->post(route('login.store'), [
            'login' => 'admin',
            'password' => 'incorrect-password',
        ])->assertRedirect()->assertSessionHasErrors('login');

        $this->post(route('login.store'), [
            'login' => 'admin',
            'password' => 'incorrect-password',
        ])->assertRedirect()->assertSessionHasErrors('login');
    }

    public function test_password_reset_requires_twelve_characters_and_its_token_is_single_use(): void
    {
        $user = User::factory()->create(['rol' => 'Vendedor']);
        DB::table('sessions')->insert([
            'id' => 'password-reset-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        $token = Password::createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors([
                'password' => 'La contraseña debe tener al menos 12 caracteres.',
            ]);

        $password = 'New-Secure-Phrase-For-Testing-2026';
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('login'))
            ->assertSessionHas(
                'status',
                'Tu contraseña fue restablecida. Ya puedes iniciar sesión.'
            );

        $this->assertTrue(Hash::check($password, $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'password-reset-session']);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasErrors('email');
    }

    public function test_expired_or_invalid_password_reset_token_has_a_clear_spanish_message(): void
    {
        $user = User::factory()->create(['rol' => 'Vendedor']);
        $password = 'New-Secure-Phrase-For-Testing-2026';

        $this->from(route('password.reset', [
            'token' => 'invalid-token',
            'email' => $user->email,
        ]))
            ->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'email' => 'El enlace venció o ya fue utilizado. Solicita uno nuevo para continuar.',
            ]);
    }

    public function test_password_reset_form_explains_when_password_confirmation_does_not_match(): void
    {
        $user = User::factory()->create(['rol' => 'Vendedor']);
        $token = Password::createToken($user);

        $this->followingRedirects()
            ->from(route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'New-Secure-Phrase-For-Testing-2026',
                'password_confirmation' => 'Different-Secure-Phrase-For-Testing-2026',
            ])
            ->assertOk()
            ->assertSee('Las contraseñas no coinciden.');
    }

    public function test_password_reset_email_uses_branded_view_and_configured_expiration(): void
    {
        $user = User::factory()->create([
            'rol' => 'Vendedor',
            'name' => 'Vendedor de prueba',
        ]);
        $notification = new ResetPasswordNotification('test-reset-token');
        $message = $notification->toMail($user);
        $html = (string) $message->render();

        $this->assertSame('emails.auth.password-reset', $message->view);
        $this->assertSame(
            config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            $message->viewData['expirationMinutes']
        );
        $this->assertStringContainsString('Vendedor de prueba', $html);
        $this->assertStringContainsString('RESMAP', $html);
        $this->assertStringContainsString('Crear nueva contraseña', $html);
        $this->assertStringContainsString('30 minutos', $html);
        $this->assertStringContainsString('test-reset-token', $html);
    }

    public function test_inactive_user_cannot_request_a_password_reset_email(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'rol' => 'Vendedor',
            'activo' => false,
        ]);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas(
                'status',
                'Si el correo está asociado a una cuenta activa, recibirás instrucciones. Si pediste un enlace recientemente, revisa tu correo antes de solicitar otro.'
            );

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_unknown_email_receives_the_same_password_reset_confirmation_as_inactive_email(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'not-registered@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas(
                'status',
                'Si el correo está asociado a una cuenta activa, recibirás instrucciones. Si pediste un enlace recientemente, revisa tu correo antes de solicitar otro.'
            );
    }
}
