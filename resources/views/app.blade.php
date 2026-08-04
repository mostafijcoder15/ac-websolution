<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            // (function() {
            //     const appearance = '{{ $appearance ?? "system" }}';

            //     if (appearance === 'system') {
            //         const prefersDark = window.matchMedia('(prefers-color-scheme: white)').matches;

            //         if (prefersDark) {
            //             document.documentElement.classList.add('white');
            //         }
            //     }
            // })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: white;
            }

            /* html.dark {
                background-color: oklch(0.145 0 0);
            } */
        </style>

        {{-- Print Styles --}}
        <style>
            @media print {
                @page { margin: 8mm; }

                html, body {
                    background: white !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    overflow: visible !important;
                }

                /* Hide sidebar completely */
                [data-slot="sidebar"],
                [data-sidebar="sidebar"],
                .group[data-slot="sidebar"] {
                    display: none !important;
                    position: static !important;
                }

                /* Fix sidebar wrapper: remove flex, let content flow */
                [data-slot="sidebar-wrapper"] {
                    display: block !important;
                    min-height: auto !important;
                    overflow: visible !important;
                    transform: none !important;
                }

                /* SidebarInset: expand full width */
                [data-slot="sidebar-inset"] {
                    margin: 0 !important;
                    padding: 0 !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    min-height: auto !important;
                    box-shadow: none !important;
                    border-radius: 0 !important;
                }

                /* Hide AppSidebarHeader (breadcrumbs bar) */
                [data-slot="sidebar-inset"] > header {
                    display: none !important;
                }

                /* Hide buttons row */
                .print\:hidden {
                    display: none !important;
                }

                /* Payslip print fix */
                #payslip-content {
                    box-shadow: none !important;
                    border: none !important;
                    border-radius: 0 !important;
                    overflow: visible !important;
                }

                /* Ensure background colors print */
                * {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
            }
        </style>

        <title inertia>{{ config('app.name', 'Account') }}</title>

        {{-- <link rel="icon" href="/favicon.ico" sizes="any"> --}}
        {{-- <link rel="icon" href="/favicon.svg" type="image/svg+xml"> --}}
        {{-- <link rel="apple-touch-icon" href="/apple-touch-icon.png"> --}}

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
        @routes
        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-white">
        @inertia

    </body>
</html>
