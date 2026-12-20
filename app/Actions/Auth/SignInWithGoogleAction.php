<?php

namespace App\Actions\Auth;

use App\Models\User;
use Laravel\Socialite\AbstractUser as GoogleUser;

class SignInWithGoogleAction
{
    /**
     * Finds the account for a Google user, linking it by email or creating it.
     *
     * Returns null when Google has not verified the email, so nobody can claim an address they do not own.
     */
    public function execute(GoogleUser $googleUser): ?User
    {
        $linkedUser = User::firstWhere('google_id', $googleUser->getId());

        if ($linkedUser !== null) {
            return $this->refreshAvatar($linkedUser, $googleUser);
        }

        if (! $this->hasVerifiedEmail($googleUser)) {
            return null;
        }

        $user = User::whereRaw('lower(email) = ?', [mb_strtolower($googleUser->getEmail())])->first()
            ?? (new User(['name' => $googleUser->getName() ?: $googleUser->getEmail(), 'email' => $googleUser->getEmail()]))->startTrial();

        $user->forceFill([
            'google_id' => $googleUser->getId(),
            'avatar' => $googleUser->getAvatar(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        return $user;
    }

    protected function hasVerifiedEmail(GoogleUser $googleUser): bool
    {
        return ($googleUser->getRaw()['email_verified'] ?? false) === true;
    }

    protected function refreshAvatar(User $user, GoogleUser $googleUser): User
    {
        $user->forceFill(['avatar' => $googleUser->getAvatar()])->save();

        return $user;
    }
}
