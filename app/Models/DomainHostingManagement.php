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
        'domain_registration_date',
        'domain_expire_date',
        'hosting_registration_date',
        'hosting_expire_date',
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
        'domain_registration_date' => 'date:Y-m-d',
        'domain_expire_date' => 'date:Y-m-d',
        'hosting_registration_date' => 'date:Y-m-d',
        'hosting_expire_date' => 'date:Y-m-d',
    ];

    /**
     * Both services can expire on different dates. Domain comes first so the
     * display order is stable no matter which date is nearer.
     *
     * @return array<int, array{service: string, label: string, date: \Carbon\Carbon|null, registration: \Carbon\Carbon|null}>
     */
    public function expiryEntries(): array
    {
        return [
            [
                'service' => 'domain',
                'label' => 'Domain',
                'date' => $this->domain_expire_date,
                'registration' => $this->domain_registration_date,
            ],
            [
                'service' => 'hosting',
                'label' => 'Hosting',
                'date' => $this->hosting_expire_date,
                'registration' => $this->hosting_registration_date,
            ],
        ];
    }

    /**
     * The earliest expiry date of the services that are actually in use.
     * Null when the record has no expiry date at all.
     */
    public function nextExpiryDate(): ?\Carbon\Carbon
    {
        $dates = array_values(array_filter(
            [$this->domain_expire_date, $this->hosting_expire_date],
            fn ($date) => $date !== null
        ));

        if ($dates === []) {
            return null;
        }

        usort($dates, fn ($a, $b) => $a->timestamp <=> $b->timestamp);

        return $dates[0];
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(DomainHostingEmailLog::class)->latest('sent_at');
    }
}
