<?php

namespace App\Models;

use App\Plan;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\TwoFactorAuthenticatable;
use RuntimeException;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'google_id', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Mirrors the column defaults, so a freshly created account is not an admin before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'plan' => Plan::class,
            'plan_ends_at' => 'datetime',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Gives a brand new account its free trial; the caller saves it.
     */
    public function startTrial(): static
    {
        $trialDays = (int) config('drive.trial_days');

        if ($trialDays < 1) {
            throw new RuntimeException('drive.trial_days must be at least 1. Run `php artisan optimize:clear` if the config cache predates it.');
        }

        return $this->forceFill(['plan' => Plan::Trial, 'plan_ends_at' => now()->addDays($trialDays)]);
    }

    /**
     * When an item this account creates now gets deleted. An account without a plan keeps items as long as a trial does.
     */
    public function retentionEndsAt(): CarbonInterface
    {
        return now()->addDays(($this->plan ?? Plan::Trial)->retentionDays());
    }

    public function hasActivePlan(): bool
    {
        return $this->plan !== null && ($this->plan_ends_at === null || $this->plan_ends_at->isFuture());
    }

    /**
     * The plan and its last day in the customers' time zone, e.g. "Básico hasta el 20 de enero de 2027".
     */
    public function planWithEnd(): string
    {
        $end = $this->plan_ends_at?->setTimezone(config('drive.timezone'))->locale('es')->isoFormat('LL');

        return $this->plan?->label().($end === null ? ' sin vencimiento' : " hasta el {$end}");
    }

    /**
     * The last day one more month of Básico would give, as a local date: what the payment form suggests.
     * It counts from the end of the current Básico period, or from today when there is none ahead.
     */
    public function renewsUntil(): string
    {
        $paidFrom = $this->plan === Plan::Basic && $this->plan_ends_at?->isFuture() ? $this->plan_ends_at : now();

        return $paidFrom->setTimezone(config('drive.timezone'))->addMonthNoOverflow()->toDateString();
    }

    /**
     * Bytes stored for this account, counting every version and the trash, since all of them take disk space.
     */
    public function storageUsedBytes(): int
    {
        return (int) FileVersion::query()
            ->whereIn('file_id', File::withTrashed()->where('user_id', $this->id)->select('id'))
            ->sum('size');
    }

    public function storageQuotaBytes(): int
    {
        return $this->plan?->storageQuotaBytes() ?? 0;
    }

    public function hasRoomFor(int $bytes): bool
    {
        return $this->storageUsedBytes() + $bytes <= $this->storageQuotaBytes();
    }

    /**
     * Stops an upload that would not fit in this account's space.
     *
     * @throws ValidationException
     */
    public function ensureRoomFor(int $bytes): void
    {
        if (! $this->hasRoomFor($bytes)) {
            throw ValidationException::withMessages([
                'file' => sprintf(
                    'No queda espacio: este drive ya usa %s de %s. Vacía la papelera o borra archivos para liberar espacio.',
                    Number::fileSize($this->storageUsedBytes(), maxPrecision: 1),
                    Number::fileSize($this->storageQuotaBytes()),
                ),
            ]);
        }
    }

    /**
     * What the pages show about the account's plan and space.
     *
     * @return array{code: string|null, plan: string|null, endsAt: string|null, daysLeft: int|null, active: bool, storageUsed: int, storageQuota: int}
     */
    public function planSummary(): array
    {
        return [
            'code' => $this->plan?->value,
            'plan' => $this->plan?->label(),
            'endsAt' => $this->plan_ends_at?->toIso8601String(),
            'daysLeft' => $this->plan_ends_at === null ? null : max(0, (int) ceil(now()->diffInDays($this->plan_ends_at))),
            'active' => $this->hasActivePlan(),
            'storageUsed' => $this->storageUsedBytes(),
            'storageQuota' => $this->storageQuotaBytes(),
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    public function sharesGiven(): HasMany
    {
        return $this->hasMany(Share::class, 'shared_by');
    }

    public function sharesReceived(): HasMany
    {
        return $this->hasMany(Share::class, 'shared_with');
    }
}
