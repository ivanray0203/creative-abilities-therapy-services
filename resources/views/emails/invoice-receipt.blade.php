@component('mail::message')
# Payment Received

Thank you. We have received your payment for invoice {{ $invoice->invoice_id }}. Your receipt is attached.

@component('mail::panel')
**Receipt #:** {{ $invoice->receiptNumber() }}<br>
**Amount Paid:** ${{ number_format((float) $invoice->total, 2) }}<br>
**Payment Date:** {{ ($invoice->paid_date ?? $invoice->paid_at)?->format('F j, Y') }}<br>
**Payment Method:** {{ $invoice->payment_method ?? 'Not recorded' }}
@endcomponent

@component('mail::button', ['url' => url("/client/invoices/{$invoice->id}")])
View Invoice
@endcomponent

Thanks,<br>
{{ config('cats.name') }}
@endcomponent
