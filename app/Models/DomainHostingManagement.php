<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DomainHostingManagement extends Model
{
    protected $table = 'domain_hosting_managements';

    protected $fillable = [
        'website_url',
        'client_name',
        'cpanel_username',
        'cpanel_password',
        'admin_username',
        'admin_password',
        'domain_panel',
        'domain_username',
        'domain_password',
        'domain_email',
        'service_type',
        'service_type_remarks',
        'registration_date',
        'expire_date',
        'provider_name',
        'contact_no',
        'contact_email',
        'hosting_plan',
        'server_ip',
        'address',
        'status',
        'notes',
    ];

    protected $casts = [
        'registration_date' => 'date:Y-m-d',
        'expire_date' => 'date:Y-m-d',
    ];

    public function emailLogs(): HasMany
    {
        return $this->hasMany(DomainHostingEmailLog::class)->latest('sent_at');
    }
}
