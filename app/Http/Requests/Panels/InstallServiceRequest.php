<?php

namespace App\Http\Requests\Panels;

use App\Enums\ServiceType;
use App\Http\Requests\LabInstanceRequest;
use Illuminate\Validation\Rule;

class InstallServiceRequest extends LabInstanceRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ServiceType::class), Rule::unique('services', 'type')->where('server_id', $this->route('server')->id)],
        ];
    }

    public function messages(): array
    {
        return ['type.unique' => 'That service is already installed.'];
    }
}
