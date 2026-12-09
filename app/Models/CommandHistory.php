<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommandHistory extends Model
{
    use HasFactory;

    protected $table = 'command_history';

    protected $fillable = ['lab_instance_id', 'command', 'output', 'exit_code', 'virtual_time'];

    protected function casts(): array
    {
        return ['exit_code' => 'integer', 'virtual_time' => 'integer'];
    }

    public function labInstance(): BelongsTo
    {
        return $this->belongsTo(LabInstance::class);
    }
}
