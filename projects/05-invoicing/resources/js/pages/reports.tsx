import { Head, Link } from '@inertiajs/react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import Heading from '@/components/heading';
import MonthlyChart from '@/components/monthly-chart';
import StatCard from '@/components/stat-card';
import { formatDate, formatMonth } from '@/lib/format';
import { formatMoney } from '@/lib/money';
import { reports } from '@/routes';
import type { Cents, MonthlyTotal } from '@/types';

type OverdueRow = {
    id: number;
    number: string;
    contact: string;
    due_date: string;
    days: number;
    remaining: Cents;
};
type Props = {
    monthly: MonthlyTotal[];
    overdue: OverdueRow[];
    aging: Record<string, Cents>;
};

export default function Reports({ monthly, overdue, aging }: Props) {
    const yearSales = monthly.reduce((s, m) => s + m.sales, 0);
    const yearPurchase = monthly.reduce((s, m) => s + m.purchase, 0);

    return (
        <>
            <Head title="Reports" />
            <div className="space-y-6 p-4">
                <Heading
                    title="Reports"
                    description="The last 12 months, and overdue receivables"
                />

                <div className="grid gap-4 md:grid-cols-3">
                    <StatCard
                        label="Sales, 12 months"
                        value={formatMoney(yearSales)}
                    />
                    <StatCard
                        label="Purchases, 12 months"
                        value={formatMoney(yearPurchase)}
                    />
                    <StatCard
                        label="Difference"
                        value={formatMoney(yearSales - yearPurchase)}
                        hint="A rough indicator, with VAT included"
                    />
                </div>

                <div className="rounded-xl border p-4">
                    <h2 className="mb-4 font-medium">Monthly sales and purchases</h2>
                    <MonthlyChart data={monthly} />
                    <table className="mt-6 w-full text-sm">
                        <thead className="text-left text-muted-foreground">
                            <tr>
                                <th className="py-1 font-medium">Month</th>
                                <th className="py-1 text-right font-medium">
                                    Sales
                                </th>
                                <th className="py-1 text-right font-medium">
                                    Purchases
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {monthly.map((m) => (
                                <tr key={m.month}>
                                    <td className="py-1">
                                        {formatMonth(m.month)}
                                    </td>
                                    <td className="py-1 text-right tabular-nums">
                                        {formatMoney(m.sales)}
                                    </td>
                                    <td className="py-1 text-right tabular-nums">
                                        {formatMoney(m.purchase)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="space-y-3">
                    <h2 className="font-medium">
                        Overdue receivables (aging)
                    </h2>
                    <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
                        {Object.entries(aging).map(([bucket, amount]) => (
                            <StatCard
                                key={bucket}
                                label={`${bucket} days`}
                                value={formatMoney(amount)}
                                tone={
                                    bucket === '90+' && amount > 0
                                        ? 'danger'
                                        : undefined
                                }
                            />
                        ))}
                    </div>
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="p-3 font-medium">Invoice</th>
                                    <th className="p-3 font-medium">Customer</th>
                                    <th className="p-3 font-medium">Due</th>
                                    <th className="p-3 text-right font-medium">
                                        Overdue by
                                    </th>
                                    <th className="p-3 text-right font-medium">
                                        Remaining
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {overdue.map((o) => (
                                    <tr key={o.id}>
                                        <td className="p-3 font-mono">
                                            <Link
                                                href={InvoiceController.show(
                                                    o.id,
                                                )}
                                                className="underline-offset-4 hover:underline"
                                            >
                                                {o.number}
                                            </Link>
                                        </td>
                                        <td className="p-3">{o.contact}</td>
                                        <td className="p-3">
                                            {formatDate(o.due_date)}
                                        </td>
                                        <td className="p-3 text-right">
                                            {o.days} days
                                        </td>
                                        <td className="p-3 text-right tabular-nums">
                                            {formatMoney(o.remaining)}
                                        </td>
                                    </tr>
                                ))}
                                {overdue.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="p-8 text-center text-muted-foreground"
                                        >
                                            No overdue receivables.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}

Reports.layout = {
    breadcrumbs: [{ title: 'Reports', href: reports() }],
};
