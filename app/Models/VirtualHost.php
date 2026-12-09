<?php

namespace App\Models;

use App\Enums\AppState;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VirtualHost extends Model
{
    use HasFactory;

    protected $fillable = ['server_id', 'certificate_id', 'web_server', 'server_name', 'aliases', 'document_root', 'app_state', 'uses_php', 'is_default'];

    protected function casts(): array
    {
        return ['web_server' => ServiceType::class, 'aliases' => 'array', 'app_state' => AppState::class, 'uses_php' => 'boolean', 'is_default' => 'boolean'];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }
}
