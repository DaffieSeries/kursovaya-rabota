<?php

namespace App\Http\Requests;

use App\Services\PetMatchmaker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WizardAnswersRequest extends FormRequest
{
    /**
     * The wizard is public.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'space' => ['required_without:dimensions', 'string', Rule::in(array_keys(PetMatchmaker::LEGACY_SPACE_LIMITS))],
            'dimensions' => ['required_without:space', 'filled', 'array:length,width,height'],
            'dimensions.length' => ['required_with:dimensions', 'integer', 'min:1', 'max:500'],
            'dimensions.width' => ['required_with:dimensions', 'integer', 'min:1', 'max:500'],
            'dimensions.height' => ['required_with:dimensions', 'integer', 'min:1', 'max:500'],
            'food' => ['required', 'string', Rule::in(PetMatchmaker::FOOD)],
            'gear' => ['required', 'string', Rule::in(PetMatchmaker::GEAR)],
            'time' => ['required', 'string', Rule::in(PetMatchmaker::TIME)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'space' => 'место',
            'dimensions' => 'габариты',
            'dimensions.length' => 'доступная длина',
            'dimensions.width' => 'доступная ширина',
            'dimensions.height' => 'доступная высота',
            'food' => 'кормление',
            'gear' => 'оборудование',
            'time' => 'время активности',
        ];
    }

    /**
     * @return array{space?: string, dimensions?: array{length: int|numeric-string, width: int|numeric-string, height: int|numeric-string}, food: string, gear: string, time: string}
     */
    public function answers(): array
    {
        return $this->validated();
    }
}
