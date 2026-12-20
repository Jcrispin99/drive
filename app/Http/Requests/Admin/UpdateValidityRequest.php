<?php

namespace App\Http\Requests\Admin;

use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateValidityRequest extends FormRequest
{
    /**
     * Admins only; the route's can:admin middleware already checks it.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * "No end date" is its own field, so a date left empty by mistake never gives unlimited access.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'no_end' => ['required', 'boolean'],
            'ends_on' => [
                Rule::excludeIf($this->boolean('no_end')),
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.now(config('drive.timezone'))->toDateString(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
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
    public function endsAt(): ?CarbonInterface
    {
        if ($this->boolean('no_end')) {
            return null;
        }

        return $this->date('ends_on', 'Y-m-d', config('drive.timezone'))->endOfDay()->utc();
    }
}
