<?php

namespace App\Models;

use App\Enums\ProgressStatus;
use App\Enums\StageKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabProgress extends Model
{
    use HasFactory;

    protected $table = 'lab_progress';

    protected $fillable = ['user_id', 'lab_id', 'status', 'stuck_stage', 'visits', 'xp_awarded', 'completed_at'];

    protected function casts(): array
    {
        return ['status' => ProgressStatus::class, 'stuck_stage' => StageKey::class, 'visits' => 'integer', 'xp_awarded' => 'integer', 'completed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }
}
