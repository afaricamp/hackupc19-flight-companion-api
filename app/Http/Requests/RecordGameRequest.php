<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\BoardingPass;
use Illuminate\Foundation\Http\FormRequest;
use LogicException;

final class RecordGameRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // The game client sends decimals with a comma in some locales.
        foreach (['score', 'multiplier'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $this->merge([$field => str_replace(',', '.', $value)]);
            }
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'score' => ['required', 'numeric', 'min:0', 'max:'.config()->integer('game.max_score')],
            'multiplier' => ['required', 'numeric', 'min:0', 'max:'.config()->float('game.max_multiplier')],
        ];
    }

    public function score(): float
    {
        return $this->float('score');
    }

    public function multiplier(): float
    {
        return $this->float('multiplier');
    }

    /**
     * The boarding pass the AuthenticateBoardingPass middleware found for this request.
     */
    public function boardingPass(): BoardingPass
    {
        $boardingPass = $this->attributes->get(BoardingPass::class);
        if (! $boardingPass instanceof BoardingPass) {
            throw new LogicException('The route has no boarding-pass middleware.');
        }

        return $boardingPass;
    }
}
