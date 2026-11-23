<?php

namespace App\Mail;

use App\Models\DomainHostingManagement;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DomainHostingReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public ?Carbon $expireDate;
    public ?int $daysLeft;
    public string $expiryStatus;

    public function __construct(public DomainHostingManagement $record)
    {
        $this->expireDate = $record->expire_date
            ? Carbon::parse($record->expire_date)
            : null;

        $this->daysLeft = $this->expireDate
            ? (int) now()->startOfDay()->diffInDays($this->expireDate->copy()->startOfDay(), false)
            : null;

        $this->expiryStatus = match (true) {
            is_null($this->daysLeft) => 'No expiry date on record',
            $this->daysLeft < 0      => 'Expired ' . abs($this->daysLeft) . ' day(s) ago',
            $this->daysLeft === 0    => 'Expires today',
            $this->daysLeft <= 30    => 'Expiring soon — ' . $this->daysLeft . ' day(s) left',
            default                  => $this->daysLeft . ' day(s) remaining',
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Domain & Hosting Reminder — ' . $this->record->website_url,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.domain-hosting-reminder',
        );
    }
}
