<?php

namespace App\Http\Requests\Panels;

use App\Http\Requests\LabInstanceRequest;

class UpdateDomainRequest extends LabInstanceRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('nameservers')) {
            $this->splitHostnames('nameservers');
        }
    }

    public function rules(): array
    {
        return [
            'nameservers' => ['sometimes', 'required', 'array', 'min:1', 'max:4'],
            'nameservers.*' => ['string', 'regex:'.self::HOSTNAME],
            'expires_on' => ['sometimes', 'required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'registered' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['nameservers.*.regex' => 'Each nameserver must be a hostname such as ns1.clouddns.test.'];
    }
}
