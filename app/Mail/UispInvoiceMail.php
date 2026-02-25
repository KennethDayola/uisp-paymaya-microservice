<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UispInvoiceMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public string $invoiceNumber,
        public string $dueDate,
        public float $totalDue,
        /** @var array<int, array{description:string, amount:float}> */
        public array $items,
        public string $payUrl,
    ) {
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your UISP Invoice - ' . $this->invoiceNumber . ' - Due Now',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.uisp-invoice',
            with: [
                'invoiceNumber' => $this->invoiceNumber,
                'dueDate' => $this->dueDate,
                'totalDue' => $this->totalDue,
                'items' => $this->items,
                'payUrl' => $this->payUrl,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}

