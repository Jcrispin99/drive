<?php

namespace App\Http\Requests\Admin;

use App\Concerns\LastDayValidationRules;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateValidityRequest extends FormRequest
{
    use LastDayValidationRules;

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
            'ends_on' => [Rule::excludeIf($this->boolean('no_end')), ...$this->lastDayRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->lastDayMessages();
    }

    public function endsAt(): ?CarbonInterface
    {
        return $this->boolean('no_end') ? null : $this->endOfLastDay();
    }
}
