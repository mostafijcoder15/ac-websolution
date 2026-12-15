<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Domain & Hosting List</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1f2937; padding: 18px 22px; }

        .header { background: #1e3a8a; color: #fff; padding: 14px 18px; border-radius: 6px; margin-bottom: 12px; }
        .header table { width: 100%; border-collapse: collapse; }
        .header .title { font-size: 16px; font-weight: bold; }
        .header .subtitle { color: #bfdbfe; font-size: 9px; margin-top: 3px; }
        .header .meta { text-align: right; font-size: 9px; color: #bfdbfe; }

        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 5px 6px; font-size: 8px; font-weight: bold; color: #374151; text-align: left; }
        table.data th.right { text-align: right; }
        table.data th.center { text-align: center; }
        table.data td { border: 1px solid #e5e7eb; padding: 4px 6px; font-size: 8px; vertical-align: top; word-wrap: break-word; }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data tbody tr:nth-child(even) td { background: #fafafa; }

        .badge { display: inline-block; padding: 1px 8px; border-radius: 9999px; font-size: 8px; font-weight: bold; }
        .badge-active { background: #dcfce7; color: #15803d; }
        .badge-expired { background: #fee2e2; color: #b91c1c; }
        .badge-suspended { background: #fef3c7; color: #b45309; }

        .expired-day { color: #dc2626; font-weight: bold; }
        .warn-day { color: #b45309; font-weight: bold; }
        .muted { color: #6b7280; font-size: 7px; }
        .empty { text-align: center; color: #9ca3af; padding: 20px !important; }
        .footer-meta { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    {{-- Company Header --}}
    @include('pdf._header', ['title' => 'DOMAIN & HOSTING LIST', 'subtitle' => $subtitle ?? 'All Records'])

    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:26px;">#</th>
                @if(isset($columns['website_url']))<th>Website URL</th>@endif
                @if(isset($columns['cpanel']))<th>cPanel (User | Pass)</th>@endif
                @if(isset($columns['admin']))<th>Admin (User | Pass)</th>@endif
                @if(isset($columns['domain_panel']))<th>Domain Panel (User | Pass & Email)</th>@endif
                @if(isset($columns['contact']))<th>Contact Person / Provider</th>@endif
                @if(isset($columns['registration']))<th class="center">Registration</th>@endif
                @if(isset($columns['expire']))<th class="center">Expire</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($records as $i => $r)
                @php
                    $daysLeftOf = function ($date) {
                        if (!$date) {
                            return null;
                        }
                        $target = \Carbon\Carbon::parse($date)->startOfDay();

                        return (int) now()->startOfDay()->diffInDays($target, false);
                    };
                    $domainExpire = $r->domain_expire_date;
                    $hostingExpire = $r->hosting_expire_date;
                @endphp
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    @if(isset($columns['website_url']))<td style="font-weight:bold;">{{ $r->website_url }}</td>@endif
                    @if(isset($columns['cpanel']))<td>{{ $r->cpanel_username ?: '—' }} | {{ $r->cpanel_password ?: '—' }}</td>@endif
                    @if(isset($columns['admin']))<td>{{ $r->admin_username ?: '—' }} | {{ $r->admin_password ?: '—' }}</td>@endif
                    @if(isset($columns['domain_panel']))
                        <td>
                            <div style="font-weight:bold;">{{ $r->domain_panel ?: '—' }}</div>
                            <div>{{ $r->domain_username ?: '—' }} | {{ $r->domain_password ?: '—' }}</div>
                            <div class="muted">{{ $r->domain_email ?: '—' }}</div>
                        </td>
                    @endif
                    @if(isset($columns['contact']))
                        <td>
                            @if($r->client_name)<div style="font-weight:bold;">{{ $r->client_name }}</div>@endif
                            {{ $r->provider_name ?: '—' }}
                            @if($r->contact_no)
                                <div class="muted">{{ $r->contact_no }}</div>
                            @endif
                        </td>
                    @endif
                    @if(isset($columns['registration']))
                        <td class="center">
                            @if($r->domain_registration_date)
                                <div>D: {{ \Carbon\Carbon::parse($r->domain_registration_date)->format('d-m-Y') }}</div>
                            @endif
                            @if($r->hosting_registration_date)
                                <div>H: {{ \Carbon\Carbon::parse($r->hosting_registration_date)->format('d-m-Y') }}</div>
                            @endif
                            @if(!$r->domain_registration_date && !$r->hosting_registration_date)
                                &mdash;
                            @endif
                        </td>
                    @endif
                    @if(isset($columns['expire']))
                        <td class="center">
                            @foreach([['D', $domainExpire], ['H', $hostingExpire]] as [$tag, $date])
                                @continue(!$date)
                                @php $daysLeft = $daysLeftOf($date); @endphp
                                <div>
                                    {{ $tag }}: {{ \Carbon\Carbon::parse($date)->format('d-m-Y') }}
                                    @if($daysLeft < 0)
                                        <span class="expired-day">({{ abs($daysLeft) }}d)</span>
                                    @elseif($daysLeft <= 30)
                                        <span class="warn-day">({{ $daysLeft }}d)</span>
                                    @else
                                        <span class="muted">({{ $daysLeft }}d)</span>
                                    @endif
                                </div>
                            @endforeach
                            @if(!$domainExpire && !$hostingExpire)
                                &mdash;
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 1 }}" class="empty">No records found</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-meta">Total {{ $records->count() }} records · Generated at {{ $generatedAt }}</div>
</body>
</html>
