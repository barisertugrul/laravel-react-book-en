import { Form, Head, Link } from '@inertiajs/react';
import { Ban, FileDown } from 'lucide-react';
import { useState } from 'react';
import ContactController from '@/actions/App/Http/Controllers/ContactController';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import FormField, { selectClass } from '@/components/form-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import InvoiceStatusBadge from '@/components/invoice-status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/format';
import { formatMoney } from '@/lib/money';
import { cancel, pdf } from '@/routes/invoices';
import { store as storePayment } from '@/routes/invoices/payments';
import type { Invoice, Option } from '@/types';

type Props = {
    invoice: Required<Invoice>;
    vatBreakdown: Record<string, number>;
    paymentMethods: Option[];
};

const today = () => new Date().toLocaleDateString('sv-SE'); // "2026-11-23" format, in local time

/** Turns cents into text for the form: 125050 → "1250.50" */
const toInput = (cents: number) =>
    `${Math.trunc(cents / 100)}.${String(cents % 100).padStart(2, '0')}`;

export default function InvoiceShow({
    invoice,
    vatBreakdown,
    paymentMethods,
}: Props) {
    const [cancelOpen, setCancelOpen] = useState(false);
    const canPay = !invoice.cancelled_at && invoice.remaining > 0;
    const canCancel = !invoice.cancelled_at && invoice.paid_total === 0;

    return (
        <>
            <Head title={invoice.number} />
            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Heading
                            title={invoice.number}
                            description={`${invoice.type === 'sales' ? 'Sales' : 'Purchase'} invoice · ${formatDate(invoice.issue_date)} · due ${formatDate(invoice.due_date)}`}
                        />
                        <InvoiceStatusBadge status={invoice.status} />
                    </div>
                    <div className="flex gap-2">
                        <Button asChild variant="outline">
                            <a href={pdf.url(invoice.id)}>
                                <FileDown /> PDF
                            </a>
                        </Button>
                        {canCancel && (
                            <Button
                                variant="outline"
                                onClick={() => setCancelOpen(true)}
                            >
                                <Ban /> Cancel invoice
                            </Button>
                        )}
                    </div>
                </div>

                {invoice.cancelled_at && (
                    <div className="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                        This invoice was canceled on {formatDate(invoice.cancelled_at)}.
                        Reason: {invoice.cancel_reason}
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="space-y-4 lg:col-span-2">
                        <div className="rounded-xl border p-4 text-sm">
                            <Link
                                href={ContactController.show(
                                    invoice.contact.id,
                                )}
                                className="font-medium underline-offset-4 hover:underline"
                            >
                                {invoice.contact.name}
                            </Link>
                            <div className="text-muted-foreground">
                                {[
                                    invoice.contact.tax_office,
                                    invoice.contact.tax_number,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </div>
                        </div>

                        <div className="overflow-x-auto rounded-xl border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left text-muted-foreground">
                                    <tr>
                                        <th className="p-3 font-medium">
                                            Description
                                        </th>
                                        <th className="p-3 text-right font-medium">
                                            Quantity
                                        </th>
                                        <th className="p-3 text-right font-medium">
                                            Unit price
                                        </th>
                                        <th className="p-3 text-right font-medium">
                                            Disc.
                                        </th>
                                        <th className="p-3 text-right font-medium">
                                            VAT
                                        </th>
                                        <th className="p-3 text-right font-medium">
                                            Amount
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {invoice.lines.map((l) => (
                                        <tr key={l.id}>
                                            <td className="p-3">
                                                {l.description}
                                            </td>
                                            <td className="p-3 text-right tabular-nums">
                                                {Number(
                                                    l.quantity,
                                                ).toLocaleString('en-US')}
                                            </td>
                                            <td className="p-3 text-right tabular-nums">
                                                {formatMoney(l.unit_price)}
                                            </td>
                                            <td className="p-3 text-right">
                                                {l.discount_rate
                                                    ? `${l.discount_rate}%`
                                                    : ''}
                                            </td>
                                            <td className="p-3 text-right">
                                                {l.vat_rate}%
                                            </td>
                                            <td className="p-3 text-right tabular-nums">
                                                {formatMoney(l.net)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <dl className="ml-auto w-72 space-y-1 text-sm">
                            <Row
                                label="Subtotal"
                                value={formatMoney(invoice.subtotal)}
                            />
                            {invoice.discount_total > 0 && (
                                <Row
                                    label="Discount"
                                    value={`-${formatMoney(invoice.discount_total)}`}
                                />
                            )}
                            {Object.entries(vatBreakdown).map(([rate, vat]) => (
                                <Row
                                    key={rate}
                                    label={`VAT (${rate}%)`}
                                    value={formatMoney(vat)}
                                />
                            ))}
                            <div className="flex justify-between border-t pt-2 text-base font-semibold">
                                <dt>Total</dt>
                                <dd className="tabular-nums">
                                    {formatMoney(invoice.total)}
                                </dd>
                            </div>
                            <Row
                                label="Paid"
                                value={formatMoney(invoice.paid_total)}
                            />
                            <Row
                                label="Remaining"
                                value={formatMoney(invoice.remaining)}
                            />
                        </dl>
                    </div>

                    <div className="space-y-4">
                        <h2 className="font-medium">
                            {invoice.type === 'sales'
                                ? 'Payments received'
                                : 'Payments'}
                        </h2>
                        {invoice.payments.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                No payments yet.
                            </p>
                        )}
                        <ul className="divide-y rounded-xl border text-sm">
                            {invoice.payments.map((p) => (
                                <li
                                    key={p.id}
                                    className="flex justify-between gap-2 p-3"
                                >
                                    <div>
                                        <div>
                                            {formatDate(p.paid_at)} ·{' '}
                                            {
                                                paymentMethods.find(
                                                    (m) => m.value === p.method,
                                                )?.label
                                            }
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {[p.note, p.user?.name]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </div>
                                    </div>
                                    <div className="font-medium tabular-nums">
                                        {formatMoney(p.amount)}
                                    </div>
                                </li>
                            ))}
                        </ul>

                        {canPay && (
                            <Form
                                {...storePayment.form(invoice.id)}
                                resetOnSuccess
                                className="space-y-3 rounded-xl border p-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <h3 className="text-sm font-medium">
                                            Record a payment
                                        </h3>
                                        {/* Default amount: the whole remaining balance */}
                                        <FormField
                                            name="amount"
                                            label="Amount ($)"
                                            inputMode="decimal"
                                            defaultValue={toInput(
                                                invoice.remaining,
                                            )}
                                            error={errors.amount}
                                        />
                                        <FormField
                                            name="paid_at"
                                            label="Date"
                                            type="date"
                                            defaultValue={today()}
                                            max={today()}
                                            error={errors.paid_at}
                                        />
                                        <div className="grid gap-2">
                                            <Label htmlFor="method">
                                                Method
                                            </Label>
                                            <select
                                                id="method"
                                                name="method"
                                                className={selectClass}
                                            >
                                                {paymentMethods.map((m) => (
                                                    <option
                                                        key={m.value}
                                                        value={m.value}
                                                    >
                                                        {m.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errors.method}
                                            />
                                        </div>
                                        <FormField
                                            name="note"
                                            label="Note"
                                            placeholder="Receipt no., description…"
                                            error={errors.note}
                                        />
                                        <Button
                                            className="w-full"
                                            disabled={processing}
                                        >
                                            Save
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}
                    </div>
                </div>
            </div>

            <Dialog open={cancelOpen} onOpenChange={setCancelOpen}>
                <DialogContent>
                    <Form
                        {...cancel.form(invoice.id)}
                        onSuccess={() => setCancelOpen(false)}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <DialogHeader>
                                    <DialogTitle>
                                        Cancel {invoice.number}?
                                    </DialogTitle>
                                    <DialogDescription>
                                        The invoice isn't deleted: it stays on record
                                        with its number, marked “Cancelled”, and leaves
                                        balances and reports. This can't be
                                        undone.
                                    </DialogDescription>
                                </DialogHeader>
                                <FormField
                                    name="reason"
                                    label="Cancellation reason"
                                    autoFocus
                                    error={errors.reason}
                                />
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setCancelOpen(false)}
                                    >
                                        Cancel
                                    </Button>
                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        Cancel invoice
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function Row({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex justify-between">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="tabular-nums">{value}</dd>
        </div>
    );
}

InvoiceShow.layout = {
    breadcrumbs: [{ title: 'Invoices', href: InvoiceController.index() }],
};
