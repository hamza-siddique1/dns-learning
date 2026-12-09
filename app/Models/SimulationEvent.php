<?php

namespace App\Models;

use App\Enums\StageKey;
use App\Enums\StageStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimulationEvent extends Model
{
    use HasFactory;

    protected $fillable = ['lab_instance_id', 'type', 'stage', 'status', 'message', 'virtual_time'];

    protected function casts(): array
    {
        return ['stage' => StageKey::class, 'status' => StageStatus::class, 'virtual_time' => 'integer'];
    }

    public function labInstance(): BelongsTo
    {
        return $this->belongsTo(LabInstance::class);
    }
}
