import { Form, Head } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import TicketController from '@/actions/App/Http/Controllers/TicketController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const deviceTypes = ['Phone', 'Laptop', 'Desktop', 'Tablet', 'Smartwatch', 'Game console', 'Other'];

function Field({ name, label, error, ...props }: { name: string; label: string; error?: string } & ComponentProps<'input'>) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input id={name} name={name} {...props} />
            <InputError message={error} />
        </div>
    );
}

export default function TicketsCreate() {
    return (
        <>
            <Head title="New repair ticket" />
            <div className="p-4">
                <Heading title="New repair ticket" description="Enter the customer and device details when you take in a device." />
                <Form {...TicketController.store.form()} className="grid max-w-3xl gap-8 md:grid-cols-2">
                    {({ processing, errors }) => (
                        <>
                            <section className="space-y-4">
                                <h3 className="font-medium">Customer</h3>
                                <Field name="customer_phone" label="Phone" type="tel" placeholder="(212) 555-0147" autoFocus error={errors.customer_phone} />
                                <p className="-mt-2 text-xs text-muted-foreground">If a customer has come in with this number before, the ticket is linked to them.</p>
                                <Field name="customer_name" label="Full name" error={errors.customer_name} />
                                <Field name="customer_email" label="Email (for status updates)" type="email" error={errors.customer_email} />
                            </section>
                            <section className="space-y-4">
                                <h3 className="font-medium">Device</h3>
                                <div className="grid gap-2">
                                    <Label htmlFor="device_type">Device type</Label>
                                    <select id="device_type" name="device_type" defaultValue="Phone" className="h-9 rounded-md border border-input bg-transparent px-3 text-sm">
                                        {deviceTypes.map((t) => <option key={t}>{t}</option>)}
                                    </select>
                                    <InputError message={errors.device_type} />
                                </div>
                                <div className="grid grid-cols-2 gap-3">
                                    <Field name="brand" label="Brand" error={errors.brand} />
                                    <Field name="model" label="Model" error={errors.model} />
                                </div>
                                <Field name="serial_number" label="Serial number / IMEI" error={errors.serial_number} />
                            </section>
                            <section className="space-y-4 md:col-span-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="problem">Problem description</Label>
                                    <textarea id="problem" name="problem" rows={3} className="rounded-md border border-input bg-transparent px-3 py-2 text-sm" placeholder="In the customer's own words" />
                                    <InputError message={errors.problem} />
                                </div>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field name="accessories" label="Accessories received" placeholder="Charger, case..." error={errors.accessories} />
                                    <Field name="estimated_cost" label="Estimated cost ($)" type="number" min={0} error={errors.estimated_cost} />
                                </div>
                                <Button disabled={processing}>Create ticket</Button>
                            </section>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

TicketsCreate.layout = {
    breadcrumbs: [
        { title: 'Repair tickets', href: TicketController.index() },
        { title: 'New ticket', href: TicketController.create() },
    ],
};
