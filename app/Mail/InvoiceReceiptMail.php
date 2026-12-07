<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Services\PdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the family when the clinic marks their invoice paid, with the
 * receipt attached. The PDF is rendered when the mail is sent, so it carries
 * the payment exactly as it was recorded.
 */
class InvoiceReceiptMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Invoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Payment Receipt {$this->invoice->receiptNumber()} for Invoice {$this->invoice->invoice_id}",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.invoice-receipt');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn (): string => app(PdfService::class)->receipt($this->invoice),
                "Receipt_{$this->invoice->receiptNumber()}.pdf",
            )->withMime('application/pdf'),
        ];
    }
}
