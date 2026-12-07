import { useForm } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Invoice } from '@/types/invoice';

interface MarkPaidForm {
    paid_date: string;
    payment_method: string;
    payment_reference: string;
}

const today = () => new Date().toLocaleDateString('en-CA');

/**
 * Records the payment against an invoice. For the clinic's bill to a family
 * this also issues the receipt, which is emailed to them.
 *
 * Reference: cats-frontend/src/modals/MarkAsPaidModal.tsx
 */
export default function MarkAsPaidModal({
    invoice,
    paymentMethods,
    isOpen,
    onClose,
}: {
    invoice: Invoice;
    paymentMethods: string[];
    isOpen: boolean;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm<MarkPaidForm>({
            paid_date: today(),
            payment_method: '',
            payment_reference: '',
        });

    const issuesReceipt = invoice.billed_by === 'admin';

    const close = () => {
        reset();
        clearErrors();
        onClose();
    };

    const confirm = () => {
        post(`/admin/invoices/${invoice.id}/mark-paid`, {
            preserveScroll: true,
            onSuccess: close,
        });
    };

    return (
        <Dialog open={isOpen} onOpenChange={(open) => !open && close()}>
            <DialogContent className="w-full max-w-md p-6">
                <DialogHeader>
                    <DialogTitle className="text-xl font-bold text-primary">
                        Mark Invoice as Paid
                    </DialogTitle>
                </DialogHeader>

                <p className="text-sm text-muted-foreground">
                    Record the payment for invoice{' '}
                    {invoice.invoice_id ?? `#${invoice.id}`}
                    {invoice.session_id
                        ? '. Its linked session will be completed'
                        : ''}
                    {issuesReceipt
                        ? '. A receipt will be emailed to the family'
                        : ''}
                    . This can&apos;t be reversed.
                </p>

                <div className="mt-4 grid gap-4">
                    <div>
                        <Label htmlFor="paid-date">Payment Date *</Label>
                        <Input
                            id="paid-date"
                            type="date"
                            max={today()}
                            value={data.paid_date}
                            className="mt-2 rounded-[10px]"
                            onChange={(event) =>
                                setData('paid_date', event.target.value)
                            }
                        />
                        {errors.paid_date && (
                            <p className="mt-1 text-sm text-red-600">
                                {errors.paid_date}
                            </p>
                        )}
                    </div>

                    <div>
                        <Label htmlFor="payment-method">Payment Method *</Label>
                        <Select
                            value={data.payment_method}
                            onValueChange={(value) =>
                                setData('payment_method', value)
                            }
                        >
                            <SelectTrigger
                                id="payment-method"
                                className="mt-2 rounded-[10px]"
                            >
                                <SelectValue placeholder="Select payment method" />
                            </SelectTrigger>
                            <SelectContent>
                                {paymentMethods.map((method) => (
                                    <SelectItem key={method} value={method}>
                                        {method}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {errors.payment_method && (
                            <p className="mt-1 text-sm text-red-600">
                                {errors.payment_method}
                            </p>
                        )}
                    </div>

                    <div>
                        <Label htmlFor="payment-reference">
                            Reference (optional)
                        </Label>
                        <Input
                            id="payment-reference"
                            value={data.payment_reference}
                            maxLength={100}
                            placeholder="e.g. e-Transfer or cheque number"
                            className="mt-2 rounded-[10px]"
                            onChange={(event) =>
                                setData('payment_reference', event.target.value)
                            }
                        />
                        {errors.payment_reference && (
                            <p className="mt-1 text-sm text-red-600">
                                {errors.payment_reference}
                            </p>
                        )}
                    </div>
                </div>

                <DialogFooter className="mt-6">
                    <Button
                        variant="outline"
                        className="rounded-[10px]"
                        onClick={close}
                    >
                        Cancel
                    </Button>
                    <Button
                        className="rounded-[10px]"
                        onClick={confirm}
                        disabled={processing}
                    >
                        Confirm Payment
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
