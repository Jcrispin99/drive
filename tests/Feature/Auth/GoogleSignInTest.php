<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google' => [
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'redirect' => '/auth/google/callback',
        ]]);
    }

    public function test_google_button_sends_the_visitor_to_google(): void
    {
        $this->get(route('auth.google.redirect'))
            ->assertRedirectContains('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_new_google_user_gets_a_verified_account_and_lands_in_the_drive(): void
    {
        Socialite::fake('google', $this->googleUser(id: 'google-1', email: 'ana@gmail.com', name: 'Ana Pérez'));

        $this->get(route('auth.google.callback'))->assertRedirect(route('drive.index'));

        $user = User::firstWhere('email', 'ana@gmail.com');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-1', $user->google_id);
        $this->assertSame('Ana Pérez', $user->name);
        $this->assertSame('https://lh3.googleusercontent.com/a/ana', $user->avatar);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->password);
    }

    public function test_existing_account_with_the_same_email_is_linked_instead_of_duplicated(): void
    {
        $existing = User::factory()->unverified()->create(['email' => 'ana@gmail.com']);
        Socialite::fake('google', $this->googleUser(id: 'google-1', email: 'ANA@gmail.com'));

        $this->get(route('auth.google.callback'))->assertRedirect(route('drive.index'));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame('google-1', $existing->refresh()->google_id);
        $this->assertNotNull($existing->email_verified_at);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_returning_google_user_signs_in_after_changing_email_at_google(): void
    {
        $user = User::factory()->create(['email' => 'antes@gmail.com', 'google_id' => 'google-1']);
        Socialite::fake('google', $this->googleUser(id: 'google-1', email: 'ahora@gmail.com'));

        $this->get(route('auth.google.callback'))->assertRedirect(route('drive.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $existing = User::factory()->create(['email' => 'ana@gmail.com']);
        Socialite::fake('google', $this->googleUser(id: 'google-1', email: 'ana@gmail.com', verified: false));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertNull($existing->refresh()->google_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_with_two_factor_enabled_still_has_to_pass_the_challenge(): void
    {
        $user = User::factory()->withTwoFactor()->create(['google_id' => 'google-1']);
        Socialite::fake('google', $this->googleUser(id: 'google-1', email: $user->email));

        $this->get(route('auth.google.callback'))->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
        $this->assertSame($user->id, session('login.id'));
    }

    public function test_cancelling_at_google_returns_to_login_with_a_message(): void
    {
        $this->get(route('auth.google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['google' => 'Cancelaste el inicio de sesión con Google.']);

        $this->assertGuest();
    }

    public function test_failed_exchange_with_google_returns_to_login_with_a_message(): void
    {
        Socialite::fake('google', fn () => throw new InvalidStateException);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_login_and_register_pages_offer_google_only_when_it_is_configured(): void
    {
        $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page->where('canSignInWithGoogle', true));
        $this->get(route('register'))->assertInertia(fn (AssertableInertia $page) => $page->where('canSignInWithGoogle', true));

        config(['services.google.client_id' => null]);

        $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page->where('canSignInWithGoogle', false));
    }

    protected function googleUser(string $id, string $email, string $name = 'Ana', bool $verified = true): GoogleUser
    {
        return (new GoogleUser)
            ->setRaw(['sub' => $id, 'email' => $email, 'email_verified' => $verified])
            ->map([
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'avatar' => 'https://lh3.googleusercontent.com/a/ana',
            ]);
    }
}
