<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $flightNumber = $this->input('flight_number');
        if (is_string($flightNumber)) {
            // "vy-3306", "VY 3306" and "VY3306" are the same flight.
            $this->merge(['flight_number' => strtoupper(str_replace([' ', '-'], '', $flightNumber))]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'user_name' => ['required', 'string', 'max:50'],
            'flight_number' => ['required', 'string', 'regex:/^[A-Z0-9]{2,3}[0-9]{1,4}[A-Z]?$/'],
            // The local date of the flight. A day either side of today covers every time zone.
            'date' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:yesterday', 'before_or_equal:tomorrow'],
        ];
    }

    public function userName(): string
    {
        return $this->string('user_name')->value();
    }

    public function flightNumber(): string
    {
        return $this->string('flight_number')->value();
    }

    public function flightDate(): CarbonImmutable
    {
        $date = $this->validated('date');

        return is_string($date) ? CarbonImmutable::parse($date)->startOfDay() : CarbonImmutable::today();
    }
}
