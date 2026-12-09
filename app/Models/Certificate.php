<?php

namespace App\Models;

use App\Enums\CertificateIssuer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = ['server_id', 'common_name', 'sans', 'issuer', 'issued_at', 'expires_at'];

    protected function casts(): array
    {
        return ['sans' => 'array', 'issuer' => CertificateIssuer::class, 'issued_at' => 'integer', 'expires_at' => 'integer'];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
