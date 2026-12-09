<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lab extends Model
{
    use HasFactory;

    protected $fillable = ['slug', 'title', 'difficulty', 'position', 'xp', 'guided', 'story', 'goal', 'explanation', 'required_urls', 'starting_state', 'faults', 'expected_state', 'hints'];

    protected function casts(): array
    {
        return ['guided' => 'boolean', 'required_urls' => 'array', 'starting_state' => 'array', 'faults' => 'array', 'expected_state' => 'array', 'hints' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function instances(): HasMany
    {
        return $this->hasMany(LabInstance::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LabProgress::class);
    }
}
