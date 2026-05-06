<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentConfirmationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public string $invoiceNumber,
        public float $totalInvoicePaid,
        public string $mayaReferenceNumber
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment Confirmed - Invoice ' . $this->invoiceNumber,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.payment-confirmation',
            with: [
                'invoiceNumber' => $this->invoiceNumber,
                'totalInvoicePaid' => $this->totalInvoicePaid,
                'mayaReferenceNumber' => $this->mayaReferenceNumber,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

