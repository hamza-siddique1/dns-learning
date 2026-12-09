<?php

namespace App\Http\Requests;

class TerminalRequest extends LabInstanceRequest
{
    public function rules(): array
    {
        return ['command' => ['required', 'string', 'max:200']];
    }
}
