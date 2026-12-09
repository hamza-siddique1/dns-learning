<?php

namespace App\Http\Requests\Panels;

use App\Enums\CertificateIssuer;
use App\Http\Requests\LabInstanceRequest;
use Illuminate\Validation\Rule;

class IssueCertificateRequest extends LabInstanceRequest
{
    protected function prepareForValidation(): void
    {
        $this->splitHostnames('sans');

        if (is_string($this->input('common_name'))) {
            $this->merge(['common_name' => strtolower(rtrim(trim($this->input('common_name')), '.'))]);
        }
    }

    public function rules(): array
    {
        return [
            'common_name' => ['required', 'string', 'regex:'.self::HOSTNAME_OR_WILDCARD],
            'sans' => ['present', 'array', 'max:10'],
            'sans.*' => ['string', 'regex:'.self::HOSTNAME_OR_WILDCARD],
            'issuer' => ['required', Rule::enum(CertificateIssuer::class)],
            // Negative values create an already expired certificate, for experiments.
            'valid_days' => ['required', 'integer', 'min:-30', 'max:397'],
            'virtual_host_id' => ['nullable', Rule::exists('virtual_hosts', 'id')->where('server_id', $this->route('server')->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'common_name.regex' => 'Enter a hostname such as example.test or *.example.test.',
            'sans.*.regex' => 'Alternative names must be hostnames.',
        ];
    }
}
