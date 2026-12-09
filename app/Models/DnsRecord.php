<?php

namespace App\Models;

use App\Enums\RecordType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DnsRecord extends Model
{
    use HasFactory;

    protected $fillable = ['domain_id', 'name', 'type', 'value', 'ttl', 'priority'];

    protected function casts(): array
    {
        return ['type' => RecordType::class, 'ttl' => 'integer', 'priority' => 'integer'];
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }
}
