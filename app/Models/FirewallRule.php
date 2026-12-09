<?php

namespace App\Models;

use App\Enums\FirewallAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FirewallRule extends Model
{
    use HasFactory;

    protected $fillable = ['server_id', 'port', 'action'];

    protected function casts(): array
    {
        return ['port' => 'integer', 'action' => FirewallAction::class];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
