<?php

namespace App\Concerns;

use Carbon\CarbonInterface;

trait LastDayValidationRules
{
    /**
     * Get the validation rules for an account's last day with access, sent as "ends_on".
     *
     * @return array<int, string>
     */
    protected function lastDayRules(): array
    {
        return [
            'required',
            'date_format:Y-m-d',
            'after_or_equal:'.now(config('drive.timezone'))->toDateString(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function lastDayMessages(): array
    {
        return [
            'ends_on.required' => 'Elige hasta qué día tendrá acceso.',
            'ends_on.date_format' => 'Elige una fecha válida.',
            'ends_on.after_or_equal' => 'Elige hoy o una fecha futura. Para cortar el acceso ahora, usa Suspender.',
        ];
    }

    /**
     * The chosen day counts whole in local time; dates are stored in UTC.
     */
    protected function endOfLastDay(): CarbonInterface
    {
        return $this->date('ends_on', 'Y-m-d', config('drive.timezone'))->endOfDay()->utc();
    }
}
