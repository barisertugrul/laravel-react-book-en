import { Form, Head } from '@inertiajs/react';
import ContactController from '@/actions/App/Http/Controllers/ContactController';
import FormField, { selectClass } from '@/components/form-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { Contact, Option } from '@/types';

/** One form for new and existing contacts: with a contact, we're editing. */
export default function ContactForm({
    contact,
    types,
}: {
    contact?: Contact;
    types: Option[];
}) {
    const action = contact
        ? ContactController.update.form(contact.id)
        : ContactController.store.form();
    const title = contact ? `Edit ${contact.name}` : 'New contact';

    return (
        <>
            <Head title={title} />
            <div className="p-4">
                <Heading
                    title={title}
                    description="A customer you invoice, or a supplier you buy from."
                />
                <Form
                    {...action}
                    className="grid max-w-2xl gap-4 sm:grid-cols-2"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="type">Type</Label>
                                <select
                                    id="type"
                                    name="type"
                                    defaultValue={contact?.type ?? 'customer'}
                                    className={selectClass}
                                >
                                    {types.map((t) => (
                                        <option key={t.value} value={t.value}>
                                            {t.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.type} />
                            </div>
                            <FormField
                                name="name"
                                label="Name / company"
                                defaultValue={contact?.name}
                                autoFocus
                                error={errors.name}
                            />
                            <FormField
                                name="tax_number"
                                label="Tax ID"
                                inputMode="numeric"
                                defaultValue={contact?.tax_number ?? ''}
                                error={errors.tax_number}
                            />
                            <FormField
                                name="tax_office"
                                label="Tax region"
                                defaultValue={contact?.tax_office ?? ''}
                                error={errors.tax_office}
                            />
                            <FormField
                                name="phone"
                                label="Phone"
                                type="tel"
                                defaultValue={contact?.phone ?? ''}
                                error={errors.phone}
                            />
                            <FormField
                                name="email"
                                label="Email"
                                type="email"
                                defaultValue={contact?.email ?? ''}
                                error={errors.email}
                            />
                            <div className="sm:col-span-2">
                                <FormField
                                    name="address"
                                    label="Address"
                                    defaultValue={contact?.address ?? ''}
                                    error={errors.address}
                                />
                            </div>
                            <div>
                                <Button disabled={processing}>
                                    {contact ? 'Save' : 'Create contact'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

ContactForm.layout = {
    breadcrumbs: [{ title: 'Contacts', href: ContactController.index() }],
};
