<?php

namespace App\Http\Controllers;

use App\Mail\DomainHostingReminderMail;
use App\Models\DomainHostingEmailLog;
use App\Models\DomainHostingManagement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class DomainHostingManagementController extends Controller
{
    public function index(Request $request)
    {
        $records = DomainHostingManagement::query()
            ->select([
                'id', 'website_url', 'client_name', 'cpanel_username', 'cpanel_password',
                'admin_username', 'admin_password', 'domain_panel',
                'domain_username', 'domain_password', 'domain_email', 'service_type', 'service_type_remarks',
                'registration_date', 'expire_date', 'provider_name', 'contact_no',
                'contact_email', 'hosting_plan', 'server_ip', 'address', 'status',
                'notes', 'created_at', 'updated_at',
            ])
            ->withCount([
                'emailLogs',
                'emailLogs as emails_this_month' => fn ($query) =>
                    $query->where('status', 'sent')
                        ->whereYear('sent_at', now()->year)
                        ->whereMonth('sent_at', now()->month),
            ])
            ->when($request->filled('phone'), fn ($query) =>
                $query->where('contact_no', 'like', '%' . $request->phone . '%')
            )
            ->when($request->filled('expire_date'), fn ($query) =>
                $query->whereDate('expire_date', $request->expire_date)
            )
            ->when($request->filled('status'), fn ($query) =>
                $query->where('status', $request->status)
            )
            ->orderBy('expire_date')
            ->paginate(40)
            ->withQueryString();

        return Inertia::render('domain_hosting/Index', [
            'records' => $records,
            'filters' => $request->only(['phone', 'expire_date', 'status']),
        ]);
    }

    public function store(Request $request)
    {
        DomainHostingManagement::create($this->validatedData($request));

        return back()->with('success', 'Domain and hosting record created successfully.');
    }

    public function downloadPdf(Request $request)
    {
        $allColumns = ['website_url', 'cpanel', 'admin', 'domain_panel', 'contact', 'registration', 'expire'];
        $requested = array_values(array_intersect($allColumns, (array) $request->input('columns', [])));

        $columns = empty($requested)
            ? $allColumns
            : array_values(array_unique(array_merge(['registration', 'expire'], $requested)));

        $records = $this->filteredRecords($request)->orderBy('expire_date')->get();

        $pdf = Pdf::loadView('pdf.domain-hosting-list', [
            'records' => $records,
            'subtitle' => $this->filterSubtitle($request),
            'generatedAt' => now()->format('d M Y, h:i A'),
            'columns' => array_flip($columns),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('domain-hosting-' . now()->format('Ymd-His') . '.pdf');
    }

    public function sendEmail(DomainHostingManagement $domainHostingManagement)
    {
        $email = $domainHostingManagement->contact_email ?: $domainHostingManagement->domain_email;

        if (blank($email)) {
            return back()->withErrors([
                'email' => 'No contact or domain email address is set for this record.',
            ]);
        }

        $mailable = new DomainHostingReminderMail($domainHostingManagement);

        try {
            Mail::to($email)->send($mailable);
        } catch (\Throwable $e) {
            report($e);

            $domainHostingManagement->emailLogs()->create([
                'recipient' => $email,
                'subject'   => $mailable->envelope()->subject,
                'status'    => 'failed',
                'error'     => $e->getMessage(),
                'sent_at'   => now(),
            ]);

            return back()->withErrors([
                'email' => 'Failed to send the email. Please check the mail configuration.',
            ]);
        }

        $domainHostingManagement->emailLogs()->create([
            'recipient' => $email,
            'subject'   => $mailable->envelope()->subject,
            'status'    => 'sent',
            'sent_at'   => now(),
        ]);

        return back()->with('success', 'Reminder email sent to ' . $email);
    }

    public function emailLogs(DomainHostingManagement $domainHostingManagement)
    {
        $logs = $domainHostingManagement->emailLogs()
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->get(['id', 'recipient', 'subject', 'status', 'error', 'sent_at']);

        $thisMonth = $domainHostingManagement->emailLogs()
            ->where('status', 'sent')
            ->whereYear('sent_at', now()->year)
            ->whereMonth('sent_at', now()->month)
            ->count();

        return response()->json([
            'website_url' => $domainHostingManagement->website_url,
            'emails_this_month' => $thisMonth,
            'logs' => $logs,
        ]);
    }

    public function create()
    {
        return Inertia::render('domain_hosting/Create');
    }

    public function edit(DomainHostingManagement $domainHostingManagement)
    {
        return Inertia::render('domain_hosting/Edit', [
            'record' => $this->visibleRecord($domainHostingManagement->id),
        ]);
    }

    public function update(Request $request, DomainHostingManagement $domainHostingManagement)
    {
        $data = $this->validatedData($request);

        foreach (['cpanel_password', 'admin_password', 'domain_password'] as $passwordField) {
            if (blank($data[$passwordField] ?? null)) {
                unset($data[$passwordField]);
            }
        }

        $domainHostingManagement->update($data);

        return back()->with('success', 'Domain and hosting record updated successfully.');
    }

    public function destroy(DomainHostingManagement $domainHostingManagement)
    {
        $domainHostingManagement->delete();

        return back()->with('success', 'Domain and hosting record deleted successfully.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'website_url' => ['required', 'string', 'max:255'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'cpanel_username' => ['nullable', 'string', 'max:255'],
            'cpanel_password' => ['nullable', 'string', 'max:255'],
            'admin_username' => ['nullable', 'string', 'max:255'],
            'admin_password' => ['nullable', 'string', 'max:255'],
            'domain_panel' => ['nullable', 'string', 'max:255'],
            'domain_username' => ['nullable', 'string', 'max:255'],
            'domain_password' => ['nullable', 'string', 'max:255'],
            'domain_email' => ['nullable', 'email', 'max:255'],
            'service_type' => ['required', 'in:domain,hosting,both,other'],
            'service_type_remarks' => ['nullable', 'required_if:service_type,other', 'string', 'max:255'],
            'registration_date' => ['nullable', 'date'],
            'expire_date' => ['nullable', 'date'],
            'provider_name' => ['nullable', 'string', 'max:255'],
            'contact_no' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'hosting_plan' => ['nullable', 'string', 'max:255'],
            'server_ip' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'in:active,expired,suspended'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function visibleRecord(int $id): DomainHostingManagement
    {
        return DomainHostingManagement::select([
            'id', 'website_url', 'client_name', 'cpanel_username', 'admin_username',
            'domain_panel', 'domain_username', 'domain_email', 'service_type', 'service_type_remarks',
            'registration_date', 'expire_date', 'provider_name', 'contact_no',
            'contact_email', 'hosting_plan', 'server_ip', 'address', 'status', 'notes',
        ])->findOrFail($id);
    }

    private function filteredRecords(Request $request)
    {
        return DomainHostingManagement::query()
            ->select([
                'id', 'website_url', 'client_name', 'cpanel_username', 'cpanel_password',
                'admin_username', 'admin_password', 'domain_panel',
                'domain_username', 'domain_password', 'domain_email', 'service_type', 'service_type_remarks',
                'registration_date', 'expire_date', 'provider_name', 'contact_no',
                'contact_email', 'hosting_plan', 'server_ip', 'address', 'status', 'notes',
            ])
            ->when($request->filled('phone'), fn ($query) =>
                $query->where('contact_no', 'like', '%' . $request->phone . '%')
            )
            ->when($request->filled('expire_date'), fn ($query) =>
                $query->whereDate('expire_date', $request->expire_date)
            )
            ->when($request->filled('status'), fn ($query) =>
                $query->where('status', $request->status)
            );
    }

    private function filterSubtitle(Request $request): string
    {
        $filters = [];
        if ($request->filled('phone')) $filters[] = 'Client Phone: ' . $request->phone;
        if ($request->filled('expire_date')) $filters[] = 'Expire Date: ' . $request->expire_date;
        if ($request->filled('status')) $filters[] = 'Status: ' . ucfirst($request->status);

        return $filters ? implode(' | ', $filters) : 'All domain and hosting records';
    }
}
