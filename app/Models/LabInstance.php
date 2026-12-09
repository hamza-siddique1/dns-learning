<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabInstance extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'lab_id', 'virtual_time', 'propagation_seconds', 'state_version', 'dns_cache', 'last_report'];

    protected function casts(): array
    {
        return ['virtual_time' => 'integer', 'propagation_seconds' => 'integer', 'state_version' => 'integer', 'dns_cache' => 'array', 'last_report' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    /** This student's progress row for this lab. */
    public function labProgressQuery(): Builder
    {
        return LabProgress::query()->where('user_id', $this->user_id)->where('lab_id', $this->lab_id);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    public function servers(): HasMany
    {
        return $this->hasMany(Server::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(SimulationEvent::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(CommandHistory::class);
    }

    public function hintsUsed(): HasMany
    {
        return $this->hasMany(HintUsed::class);
    }
}
