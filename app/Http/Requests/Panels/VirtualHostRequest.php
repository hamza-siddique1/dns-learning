<?php

namespace App\Http\Requests\Panels;

use App\Enums\AppState;
use App\Enums\ServiceType;
use App\Http\Requests\LabInstanceRequest;
use Illuminate\Validation\Rule;

class VirtualHostRequest extends LabInstanceRequest
{
    protected function prepareForValidation(): void
    {
        $this->splitHostnames('aliases');

        if (is_string($this->input('server_name'))) {
            $this->merge(['server_name' => strtolower(rtrim(trim($this->input('server_name')), '.'))]);
        }
    }

    public function rules(): array
    {
        return [
            'web_server' => ['required', Rule::in([ServiceType::Nginx->value, ServiceType::Apache->value])],
            'server_name' => ['required', 'string', 'regex:'.self::HOSTNAME_OR_WILDCARD],
            'aliases' => ['present', 'array', 'max:10'],
            'aliases.*' => ['string', 'regex:'.self::HOSTNAME_OR_WILDCARD],
            'document_root' => ['required', 'string', 'max:200', 'regex:#^/[A-Za-z0-9_./-]*$#'],
            'app_state' => ['required', Rule::enum(AppState::class)],
            'uses_php' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'certificate_id' => ['nullable', Rule::exists('certificates', 'id')->where('server_id', $this->route('server')->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'server_name.regex' => 'Enter a hostname such as www.example.test.',
            'aliases.*.regex' => 'Aliases must be hostnames.',
        ];
    }
}
