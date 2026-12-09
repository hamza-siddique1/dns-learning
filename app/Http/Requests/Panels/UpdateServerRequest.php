<?php

namespace App\Http\Requests\Panels;

use App\Enums\ServerStatus;
use App\Http\Requests\LabInstanceRequest;
use Illuminate\Validation\Rule;

class UpdateServerRequest extends LabInstanceRequest
{
    public function rules(): array
    {
        $unique = fn (string $column) => Rule::unique('servers', $column)
            ->where('lab_instance_id', $this->instance()->id)
            ->ignore($this->route('server')->id);

        return [
            'ipv4' => ['sometimes', 'required', 'ipv4', $unique('ipv4')],
            'ipv6' => ['sometimes', 'nullable', 'ipv6'],
            'status' => ['sometimes', 'required', Rule::enum(ServerStatus::class)],
            'network_reachable' => ['sometimes', 'boolean'],
        ];
    }
}
