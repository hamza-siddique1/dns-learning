<?php

namespace App\Http\Requests;

use App\Models\LabInstance;
use Illuminate\Foundation\Http\FormRequest;

/** Base class for anything that changes a lab instance: only its owner may. */
abstract class LabInstanceRequest extends FormRequest
{
    /** Hostname with at least two labels, e.g. ns1.clouddns.test */
    public const HOSTNAME = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/i';

    /** Same, optionally with a leading wildcard label. */
    public const HOSTNAME_OR_WILDCARD = '/^(?=.{1,253}$)(\*\.)?([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/i';

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->instance());
    }

    public function instance(): LabInstance
    {
        return $this->route('labInstance');
    }

    /** Turn "a.test, b.test" into a clean lowercase list. */
    protected function splitHostnames(string $key): void
    {
        $value = $this->input($key);

        if ($value === null || is_string($value)) {
            $value = preg_split('/[\s,]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY);
        }

        if (is_array($value)) {
            $this->merge([$key => array_values(array_unique(array_map(
                fn ($v) => is_string($v) ? strtolower(rtrim(trim($v), '.')) : $v,
                $value,
            )))]);
        }
    }
}
