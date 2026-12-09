<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Domain extends Model
{
    use HasFactory;

    protected $fillable = ['lab_instance_id', 'name', 'registered', 'expires_at', 'nameservers', 'previous_nameservers', 'nameservers_changed_at', 'dns_provider', 'provider_nameservers', 'has_zone'];

    protected function casts(): array
    {
        return ['registered' => 'boolean', 'expires_at' => 'integer', 'nameservers' => 'array', 'previous_nameservers' => 'array', 'nameservers_changed_at' => 'integer', 'provider_nameservers' => 'array', 'has_zone' => 'boolean'];
    }

    public function labInstance(): BelongsTo
    {
        return $this->belongsTo(LabInstance::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(DnsRecord::class);
    }
}
