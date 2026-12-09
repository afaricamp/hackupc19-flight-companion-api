<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RankingRequest extends FormRequest
{
    public const MAX_LIMIT = 100;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
        ];
    }

    public function limit(int $default): int
    {
        return $this->integer('limit', $default);
    }
}
