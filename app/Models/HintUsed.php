<?php

namespace App\Models;

use App\Enums\StageKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HintUsed extends Model
{
    use HasFactory;

    protected $table = 'hints_used';

    protected $fillable = ['lab_instance_id', 'stage', 'level'];

    protected function casts(): array
    {
        return ['stage' => StageKey::class, 'level' => 'integer'];
    }

    public function labInstance(): BelongsTo
    {
        return $this->belongsTo(LabInstance::class);
    }
}
