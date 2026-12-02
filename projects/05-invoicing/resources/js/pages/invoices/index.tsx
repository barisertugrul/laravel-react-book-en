import { Head, Link } from '@inertiajs/react';
import { Download, Plus, Search } from 'lucide-react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import FilterTabs from '@/components/filter-tabs';
import Heading from '@/components/heading';
import InvoiceStatusBadge from '@/components/invoice-status-badge';
import Pagination from '@/components/pagination';
import { selectClass } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFilters } from '@/hooks/use-filters';
import { formatDate } from '@/lib/format';
import { formatMoney } from '@/lib/money';
import { invoices as exportInvoices } from '@/routes/export';
import type { Invoice, InvoiceType, Paginated } from '@/types';

type Filters = { type?: InvoiceType; status?: string; q?: string };

export default function InvoicesIndex({
    invoices,
    filters,
}: {
    invoices: Paginated<Invoice>;
    filters: Filters;
}) {
    const { search, setSearch, apply } = useFilters(
        InvoiceController.index.url(),
        filters,
    );
    // The CSV downloads the same invoices as the filters on screen
    const exportUrl = exportInvoices.url({
        query: Object.fromEntries(Object.entries(filters).filter(([, v]) => v)),
    });

    return (
        <>
            <Head title="Invoices" />
            <div className="space-y-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Invoices"
                        description="Sales and purchase invoices"
                    />
                    <div className="flex gap-2">
                        <Button asChild variant="outline">
                            {/* A file download isn't an Inertia visit, so we use a plain <a> */}
                            <a href={exportUrl}>
                                <Download /> CSV
                            </a>
                        </Button>
                        <Button asChild>
                            <Link
                                href={InvoiceController.create({
                                    query: { type: filters.type ?? 'sales' },
                                })}
                            >
                                <Plus /> New invoice
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-4">
                    <FilterTabs
                        value={filters.type}
                        onChange={(type) => apply({ type })}
                        options={[
                            { label: 'All' },
                            { value: 'sales', label: 'Sales' },
                            { value: 'purchase', label: 'Purchases' },
                        ]}
                    />
                    <select
                        value={filters.status ?? ''}
                        onChange={(e) =>
                            apply({ status: e.target.value || undefined })
                        }
                        className={selectClass}
                    >
                        <option value="">Any status</option>
                        <option value="outstanding">Unpaid</option>
                        <option value="overdue">Overdue</option>
                        <option value="paid">Paid</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <div className="relative w-full max-w-xs">
                        <Search className="absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Invoice number or contact"
                            className="pl-8"
                        />
                    </div>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="p-3 font-medium">Number</th>
                                <th className="p-3 font-medium">Contact</th>
                                <th className="p-3 font-medium">Date</th>
                                <th className="p-3 font-medium">Due</th>
                                <th className="p-3 text-right font-medium">
                                    Total
                                </th>
                                <th className="p-3 text-right font-medium">
                                    Remaining
                                </th>
                                <th className="p-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {invoices.data.map((inv) => (
                                <tr key={inv.id} className="hover:bg-muted/30">
                                    <td className="p-3 font-mono">
                                        <Link
                                            href={InvoiceController.show(
                                                inv.id,
                                            )}
                                            className="font-semibold underline-offset-4 hover:underline"
                                        >
                                            {inv.number}
                                        </Link>
                                    </td>
                                    <td className="p-3">{inv.contact.name}</td>
                                    <td className="p-3 whitespace-nowrap">
                                        {formatDate(inv.issue_date)}
                                    </td>
                                    <td className="p-3 whitespace-nowrap">
                                        {formatDate(inv.due_date)}
                                    </td>
                                    <td className="p-3 text-right tabular-nums">
                                        {formatMoney(inv.total)}
                                    </td>
                                    <td className="p-3 text-right tabular-nums">
                                        {inv.remaining
                                            ? formatMoney(inv.remaining)
                                            : '—'}
                                    </td>
                                    <td className="p-3">
                                        <InvoiceStatusBadge
                                            status={inv.status}
                                        />
                                    </td>
                                </tr>
                            ))}
                            {invoices.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="p-8 text-center text-muted-foreground"
                                    >
                                        No invoices found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination page={invoices} />
            </div>
        </>
    );
}

InvoicesIndex.layout = {
    breadcrumbs: [{ title: 'Invoices', href: InvoiceController.index() }],
};
