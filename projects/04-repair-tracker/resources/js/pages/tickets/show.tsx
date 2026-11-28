import { Form, Head, router, usePage } from '@inertiajs/react';
import type { Visit } from '@inertiajs/core';
import { Check, Copy, ExternalLink, FileDown, Lock, RotateCcw, Undo2 } from 'lucide-react';
import AssignTicketController from '@/actions/App/Http/Controllers/AssignTicketController';
import TicketController from '@/actions/App/Http/Controllers/TicketController';
import TicketReceiptController from '@/actions/App/Http/Controllers/TicketReceiptController';
import TicketStatusController from '@/actions/App/Http/Controllers/TicketStatusController';
import UndoTicketStatusController from '@/actions/App/Http/Controllers/UndoTicketStatusController';
import InputError from '@/components/input-error';
import StatusBadge, { statusLabels } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatDateTime, formatPrice } from '@/lib/format';
import type { Ticket, Transition } from '@/types';

type Props = {
    ticket: Ticket;
    transitions: Transition[];
    can: { update: boolean; assign: boolean; undo: boolean };
    technicians: { id: number; name: string }[];
    undoWindowMinutes: number;
    notifyDelayMinutes: number;
};

export default function TicketsShow({ ticket, transitions, can, technicians, undoWindowMinutes, notifyDelayMinutes }: Props) {
    const [copied, copy] = useClipboard();
    const { auth } = usePage().props;

    // Can the last event be undone? (The server checks the same rules too.)
    const lastEvent = ticket.events?.[0];
    const undoable = can.undo && lastEvent?.from_status && lastEvent.reverts_event_id === null;

    /**
     * Ask for confirmation before transitions that affect the customer. Returning false cancels the request.
     * <Form> sends data as an object, or as FormData when there's a file; we handle both.
     */
    function confirmTransition(visit: Visit) {
        const data = visit.data as FormData | Record<string, unknown>;
        const value = data instanceof FormData ? data.get('status') : data.status;
        const target = transitions.find((t) => t.value === value);

        if (!target?.confirm) {
            return true;
        }

        return confirm(
            `${ticket.code} will be marked "${target.label}".\n` +
                `The customer will get an email in ${notifyDelayMinutes} minutes. Are you sure?`,
        );
    }

    function undo() {
        if (lastEvent && confirm(`Undo the change to "${statusLabels[lastEvent.to_status]}"?`)) {
            router.post(UndoTicketStatusController.url(ticket.code), {}, { preserveScroll: true });
        }
    }

    const details: [string, string | null][] = [
        ['Device', `${ticket.device_type} · ${ticket.brand} ${ticket.model ?? ''}`],
        ['Serial no.', ticket.serial_number],
        ['Accessories', ticket.accessories],
        ['Estimated cost', formatPrice(ticket.estimated_cost)],
        ['Cost', formatPrice(ticket.final_cost)],
        ['Received', formatDateTime(ticket.created_at)],
    ];

    return (
        <>
            <Head title={ticket.code} />
            <div className="grid gap-6 p-4 lg:grid-cols-[1fr_340px]">
                <div className="space-y-6">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="font-mono text-2xl font-semibold">{ticket.code}</h1>
                        <StatusBadge status={ticket.status} className="text-sm" />
                        <div className="ml-auto flex gap-2">
                            <Button variant="outline" size="sm" asChild>
                                {/* The PDF isn't an Inertia page: a plain <a> downloads it */}
                                <a href={TicketReceiptController.url(ticket.code)}>
                                    <FileDown /> Receipt (PDF)
                                </a>
                            </Button>
                            <Button variant="outline" size="sm" onClick={() => copy(ticket.tracking_url)}>
                                {copied ? <Check /> : <Copy />} Tracking link
                            </Button>
                            <Button variant="ghost" size="sm" asChild>
                                <a href={ticket.tracking_url} target="_blank" rel="noreferrer">
                                    <ExternalLink /> Customer view
                                </a>
                            </Button>
                        </div>
                    </div>

                    <Card>
                        <CardContent className="grid gap-6 sm:grid-cols-2">
                            <div>
                                <p className="text-xs text-muted-foreground uppercase">Customer</p>
                                <p className="font-medium">{ticket.customer?.name}</p>
                                <p className="text-sm"><a href={`tel:${ticket.customer?.phone}`}>{ticket.customer?.phone}</a></p>
                                <p className="text-sm text-muted-foreground">{ticket.customer?.email}</p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground uppercase">Problem</p>
                                <p className="text-sm">{ticket.problem}</p>
                            </div>
                            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm sm:col-span-2">
                                {details.map(([label, value]) => (
                                    <div key={label} className="contents">
                                        <dt className="text-muted-foreground">{label}</dt>
                                        <dd>{value || '—'}</dd>
                                    </div>
                                ))}
                            </dl>
                        </CardContent>
                    </Card>

                    {/* Status history: a timeline */}
                    <Card>
                        <CardHeader><CardTitle>Status history</CardTitle></CardHeader>
                        <CardContent>
                            <ol className="relative space-y-5 border-l pl-6">
                                {ticket.events?.map((event) => (
                                    <li key={event.id} className="relative">
                                        <span className="absolute top-1.5 -left-[29px] size-3 rounded-full border-2 border-background bg-primary" />
                                        <div className="flex flex-wrap items-center gap-2">
                                            <StatusBadge status={event.to_status} />
                                            {!event.is_public && (
                                                <span className="flex items-center gap-1 text-xs text-muted-foreground"><Lock className="size-3" /> Internal note</span>
                                            )}
                                            <span className="text-xs text-muted-foreground">
                                                {formatDateTime(event.created_at)} · {event.user?.name ?? 'System'}
                                            </span>
                                        </div>
                                        {event.note && <p className="mt-1 text-sm">{event.note}</p>}
                                    </li>
                                ))}
                            </ol>
                        </CardContent>
                    </Card>
                </div>

                <aside className="space-y-6">
                    {undoable && lastEvent && (
                        <Card className="border-amber-300 bg-amber-50/50 dark:border-amber-800 dark:bg-amber-950/30">
                            <CardContent className="space-y-3 text-sm">
                                <p>
                                    Last change: <strong>{statusLabels[lastEvent.from_status!]} → {statusLabels[lastEvent.to_status]}</strong>
                                    <span className="block text-xs text-muted-foreground">
                                        {lastEvent.user?.name} · {formatDateTime(lastEvent.created_at)}
                                    </span>
                                </p>
                                <Button variant="outline" size="sm" onClick={undo} className="w-full">
                                    <Undo2 /> Undo last change
                                </Button>
                                <p className="text-xs text-muted-foreground">
                                    {auth.user.role === 'admin'
                                        ? 'As an admin, you can always undo the last change.'
                                        : `You can undo your own change within ${undoWindowMinutes} minutes.`}{' '}
                                    If the customer email hasn't gone out yet, it never will.
                                </p>
                            </CardContent>
                        </Card>
                    )}

                    {can.update && transitions.length > 0 && (
                        <Card>
                            <CardHeader><CardTitle>Update status</CardTitle></CardHeader>
                            <CardContent>
                                <Form
                                    {...TicketStatusController.form(ticket.code)}
                                    options={{ preserveScroll: true }}
                                    onBefore={confirmTransition}
                                    resetOnSuccess
                                    className="space-y-4"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            {/* Only the transitions the state machine allows are shown */}
                                            <div className="grid gap-2">
                                                {transitions.map((t) => (
                                                    <label key={t.value} className="flex cursor-pointer items-center gap-2 rounded-md border p-2 text-sm has-checked:border-primary has-checked:bg-primary/5">
                                                        <input type="radio" name="status" value={t.value} defaultChecked={t === transitions[0]} />
                                                        {t.value === 'repairing' && ticket.status === 'ready' ? <RotateCcw className="size-3.5" /> : null}
                                                        {statusLabels[ticket.status]} → <strong>{t.label}</strong>
                                                        {t.requires_note && <span className="ml-auto text-xs text-amber-600">reason required</span>}
                                                    </label>
                                                ))}
                                                <InputError message={errors.status} />
                                            </div>
                                            {transitions.some((t) => t.value === 'ready') && (
                                                <div className="grid gap-2">
                                                    <Label htmlFor="final_cost">Cost ($)</Label>
                                                    <Input id="final_cost" name="final_cost" type="number" min={0} defaultValue={ticket.final_cost ?? ticket.estimated_cost ?? ''} />
                                                    <InputError message={errors.final_cost} />
                                                </div>
                                            )}
                                            <div className="grid gap-2">
                                                <Label htmlFor="note">Note</Label>
                                                <textarea id="note" name="note" rows={3} className="rounded-md border border-input bg-transparent px-3 py-2 text-sm" />
                                                <InputError message={errors.note} />
                                            </div>
                                            <label className="flex items-center gap-2 text-sm">
                                                <Checkbox name="is_public" value="1" defaultChecked /> Show on the customer's tracking page
                                            </label>
                                            <Button disabled={processing} className="w-full">Save</Button>
                                        </>
                                    )}
                                </Form>
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardHeader><CardTitle>Technician</CardTitle></CardHeader>
                        <CardContent>
                            {can.assign ? (
                                <select
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm"
                                    value={ticket.assigned_to ?? ''}
                                    onChange={(e) =>
                                        router.patch(AssignTicketController.url(ticket.code), { assigned_to: e.target.value || null }, { preserveScroll: true })
                                    }
                                >
                                    <option value="">Unassigned</option>
                                    {technicians.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
                                </select>
                            ) : (
                                <p className="text-sm">{ticket.technician?.name ?? 'Unassigned: the first technician to move it forward takes it.'}</p>
                            )}
                        </CardContent>
                    </Card>
                </aside>
            </div>
        </>
    );
}

TicketsShow.layout = {
    breadcrumbs: [
        { title: 'Repair tickets', href: TicketController.index() },
        { title: 'Ticket', href: TicketController.index() },
    ],
};
