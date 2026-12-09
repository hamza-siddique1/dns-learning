<?php

namespace App\Http\Requests\Panels;

use App\Enums\RecordType;
use App\Http\Requests\LabInstanceRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DnsRecordRequest extends LabInstanceRequest
{
    /** Accept "www", "@" or the full name, and store the name relative to the zone. */
    protected function prepareForValidation(): void
    {
        // Non-text input is left alone for the rules to reject.
        if (! is_string($this->input('name') ?? '') || ! is_string($this->input('value') ?? '')) {
            return;
        }

        $domain = $this->route('domain')->name;
        $name = strtolower(rtrim(trim((string) $this->input('name')), '.'));

        if ($name === '' || $name === $domain) {
            $name = '@';
        } elseif (str_ends_with($name, '.'.$domain)) {
            $name = substr($name, 0, -strlen($domain) - 1);
        }

        $value = trim((string) $this->input('value'));

        if (in_array($this->input('type'), ['CNAME', 'MX', 'NS'], true)) {
            $value = strtolower(rtrim($value, '.'));
        }

        $this->merge(['name' => $name, 'value' => $value]);
    }

    public function rules(): array
    {
        $value = match ($this->input('type')) {
            'A' => ['ipv4'],
            'AAAA' => ['ipv6'],
            'CNAME' => ['regex:/^(@|([a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63})$/'],
            'MX', 'NS' => ['regex:'.self::HOSTNAME],
            default => [],
        };

        return [
            'name' => ['required', 'string', 'max:200', 'regex:/^(@|\*|(\*\.)?[a-z0-9_]([a-z0-9_-]*[a-z0-9_])?(\.[a-z0-9_]([a-z0-9_-]*[a-z0-9_])?)*)$/'],
            'type' => ['required', Rule::enum(RecordType::class)],
            'value' => ['required', 'string', 'max:255', ...$value],
            'ttl' => ['required', 'integer', 'min:60', 'max:86400'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $name = $this->input('name');
            $type = $this->input('type');

            if ($type === 'CNAME' && $name === '@') {
                $validator->errors()->add('type', 'A CNAME is not allowed on the root domain. Use an A record.');

                return;
            }

            $others = $this->route('domain')->records()
                ->where('name', $name)
                ->when($this->route('record'), fn ($q, $record) => $q->whereKeyNot($record->id))
                ->get();

            if ($others->isNotEmpty() && ($type === 'CNAME' || $others->contains(fn ($r) => $r->type === RecordType::CNAME))) {
                $validator->errors()->add('type', "A CNAME cannot share the name \"{$name}\" with any other record.");
            } elseif ($others->contains(fn ($r) => $r->type->value === $type && $r->value === $this->input('value'))) {
                $validator->errors()->add('value', 'That exact record already exists.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function record(): array
    {
        $data = $this->validated();
        $data['priority'] = $data['type'] === 'MX' ? ($data['priority'] ?? 10) : null;

        return $data;
    }
}
