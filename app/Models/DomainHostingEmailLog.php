<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DomainHostingEmailLog extends Model
{
    protected $fillable = [
        'domain_hosting_management_id',
        'recipient',
        'subject',
        'status',
        'error',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function domainHosting(): BelongsTo
    {
        return $this->belongsTo(DomainHostingManagement::class, 'domain_hosting_management_id');
    }
}
