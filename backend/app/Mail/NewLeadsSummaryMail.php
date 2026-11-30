<?php

namespace App\Mail;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewLeadsSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Company $company,
        public $leads,
        public string $periodLabel,
        public ?string $recipientEmail = null
    ) {}

    public function envelope(): Envelope
    {
        $count = is_countable($this->leads) ? count($this->leads) : 0;
        return new Envelope(
            subject: "Lead Summary: {$count} new lead(s) – {$this->periodLabel}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.leads.new-leads-summary',
        );
    }
}
