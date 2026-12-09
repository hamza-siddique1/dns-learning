<?php

namespace App\Http\Requests;

use App\Simulation\SimulatedRequest;
use Closure;

class VisitRequest extends LabInstanceRequest
{
    public function rules(): array
    {
        return [
            'url' => ['bail', 'required', 'string', 'max:300', function (string $attribute, mixed $value, Closure $fail) {
                try {
                    SimulatedRequest::fromUrl((string) $value);
                } catch (\InvalidArgumentException) {
                    $fail('Enter an address such as https://example.test/');
                }
            }],
        ];
    }
}
