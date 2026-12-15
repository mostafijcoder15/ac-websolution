<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Domain &amp; Hosting Reminder</title>
</head>
<body style="margin:0; padding:0; background:#f3f4f6; font-family:Arial, 'Helvetica Neue', Helvetica, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:600px; max-width:600px; background:#ffffff; border-radius:10px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.08);">

                    <!-- Header -->
                    <tr>
                        <td style="background:#1e3a8a; padding:24px 30px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="color:#ffffff; font-size:18px; font-weight:bold;">Domain &amp; Hosting Reminder</td>
                                    <td align="right" style="color:#bfdbfe; font-size:13px; font-weight:bold;">WebSolution IT Limited</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Status banner -->
                    @php
                        $bannerBg = is_null($daysLeft) ? '#f3f4f6' : ($daysLeft < 0 ? '#fee2e2' : ($daysLeft <= 30 ? '#fef3c7' : '#dcfce7'));
                        $bannerColor = is_null($daysLeft) ? '#4b5563' : ($daysLeft < 0 ? '#b91c1c' : ($daysLeft <= 30 ? '#b45309' : '#15803d'));
                    @endphp
                    <tr>
                        <td style="padding:16px 30px 0;">
                            <div style="background:{{ $bannerBg }}; color:{{ $bannerColor }}; font-size:14px; font-weight:bold; text-align:center; padding:12px; border-radius:8px;">
                                {{ $expiryStatus }}
                            </div>
                        </td>
                    </tr>

                    <!-- Intro -->
                    <tr>
                        <td style="padding:20px 30px 0; font-size:14px; line-height:1.6; color:#374151;">
                            Dear {{ $record->provider_name ?: 'Customer' }},<br><br>
                            This is a reminder regarding your domain &amp; hosting service for
                            <strong>{{ $record->website_url }}</strong>. Please find the service details below.
                        </td>
                    </tr>

                    <!-- Details table -->
                    <tr>
                        <td style="padding:18px 30px 4px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; font-size:13px;">
                                @php
                                    $fmt = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('d M Y') : null;
                                    $rows = [
                                        'Website URL'               => $record->website_url,
                                        'Domain Panel'              => $record->domain_panel,
                                        'Hosting Provider'          => $record->provider_name,
                                        'Hosting Plan'              => $record->hosting_plan,
                                        'Server IP'                 => $record->server_ip,
                                        'Domain Registration'       => $fmt($record->domain_registration_date),
                                        'Domain Expire'             => $fmt($record->domain_expire_date),
                                        'Hosting Registration'      => $fmt($record->hosting_registration_date),
                                        'Hosting Expire'            => $fmt($record->hosting_expire_date),
                                        'Contact No'                => $record->contact_no,
                                        'Domain Email'              => $record->domain_email,
                                    ];
                                @endphp
                                @foreach($rows as $label => $value)
                                    <tr>
                                        <td style="padding:8px 10px; background:#f9fafb; border:1px solid #e5e7eb; font-weight:bold; color:#374151; width:40%;">{{ $label }}</td>
                                        <td style="padding:8px 10px; border:1px solid #e5e7eb; color:#111827;">{{ $value ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>

                    <!-- Note -->
                    <tr>
                        <td style="padding:18px 30px 0; font-size:12px; line-height:1.6; color:#6b7280;">
                            If your service is expiring soon, please contact us to renew and avoid any interruption.
                            For security reasons, login credentials are never included in email. Please reach out to us directly if you need access details.
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding:24px 30px; margin-top:16px;">
                            <div style="border-top:1px solid #e5e7eb; padding-top:16px; font-size:12px; color:#9ca3af;">
                                <strong style="color:#1e3a8a;">WebSolution IT Limited</strong><br>
                                Siddeswari, Dhaka-1217<br>
                                websolutioninfo24@gmail.com
                            </div>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
