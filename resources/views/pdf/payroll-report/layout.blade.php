<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $__env->getSection('title', 'Report') }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1f2937;
            padding: 18px 22px;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data th {
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            font-size: 9px;
            font-weight: bold;
            color: #374151;
            text-align: left;
        }
        table.data th.right { text-align: right; }
        table.data th.center { text-align: center; }
        table.data td {
            border: 1px solid #e5e7eb;
            padding: 5px 8px;
            font-size: 9px;
        }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data tbody tr:nth-child(even) td { background: #fafafa; }

        table.data tfoot td {
            background: #eef2ff;
            border-top: 2px solid #c7d2fe;
            font-weight: bold;
        }

        .muted { color: #6b7280; font-size: 8px; }
        .emp-name { font-weight: bold; color: #111827; }
        .emp-code { color: #9ca3af; font-size: 8px; }

        .c-orange { color: #ea580c; }
        .c-indigo { color: #4f46e5; }
        .c-green  { color: #15803d; }
        .c-red    { color: #dc2626; }

        .group-header td {
            background: #eff6ff !important;
            color: #1e3a8a;
            font-weight: bold;
            font-size: 10px;
        }

        .empty {
            text-align: center;
            color: #9ca3af;
            padding: 24px 8px !important;
        }

        .footer-meta {
            margin-top: 12px;
            font-size: 8px;
            color: #9ca3af;
            text-align: right;
        }
    </style>
</head>
<body>
    @include('pdf._header', [
        'title'    => $__env->getSection('report_title', 'Report'),
        'subtitle' => $__env->getSection('report_subtitle', ''),
    ])

    @yield('content')

    <div class="footer-meta">
        Page generated date · {{ $generatedAt ?? now()->format('d M Y, h:i A') }}
    </div>
</body>
</html>
