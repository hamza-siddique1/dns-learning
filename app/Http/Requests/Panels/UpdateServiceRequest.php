<?php

namespace App\Http\Requests\Panels;

use App\Enums\ServiceStatus;
use App\Http\Requests\LabInstanceRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateServiceRequest extends LabInstanceRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(ServiceStatus::class)]];
    }

    /** Two programs cannot listen on the same port. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->input('status') !== ServiceStatus::Running->value) {
                return;
            }

            $service = $this->route('service');
            $clash = $this->route('server')->services()
                ->whereKeyNot($service->id)
                ->where('status', ServiceStatus::Running)
                ->get()
                ->first(fn ($other) => array_intersect($other->ports, $service->ports) !== []);

            if ($clash) {
                $port = min(array_intersect($clash->ports, $service->ports));
                $validator->errors()->add('status', "{$service->type->value}: bind() to 0.0.0.0:{$port} failed (98: Address already in use). Stop {$clash->type->value} first.");
            }
        }];
    }
}
