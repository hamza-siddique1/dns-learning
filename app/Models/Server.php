<?php

namespace App\Models;

use App\Enums\ServerStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    use HasFactory;

    protected $fillable = ['lab_instance_id', 'key', 'name', 'ipv4', 'ipv6', 'status', 'network_reachable', 'is_target'];

    protected function casts(): array
    {
        return ['status' => ServerStatus::class, 'network_reachable' => 'boolean', 'is_target' => 'boolean'];
    }

    public function labInstance(): BelongsTo
    {
        return $this->belongsTo(LabInstance::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FirewallRule::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function virtualHosts(): HasMany
    {
        return $this->hasMany(VirtualHost::class);
    }
}
