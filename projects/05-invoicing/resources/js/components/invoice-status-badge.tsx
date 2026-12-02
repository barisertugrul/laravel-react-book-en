import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { InvoiceStatus } from '@/types';

const styles: Record<InvoiceStatus, { label: string; className: string }> = {
    open: {
        label: 'Open',
        className:
            'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200',
    },
    partial: {
        label: 'Partly paid',
        className:
            'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
    },
    paid: {
        label: 'Paid',
        className:
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
    },
    overdue: {
        label: 'Overdue',
        className:
            'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200',
    },
    cancelled: {
        label: 'Cancelled',
        className: 'bg-muted text-muted-foreground line-through',
    },
};

export default function InvoiceStatusBadge({
    status,
}: {
    status: InvoiceStatus;
}) {
    return (
        <Badge
            variant="secondary"
            className={cn('border-transparent', styles[status].className)}
        >
            {styles[status].label}
        </Badge>
    );
}
