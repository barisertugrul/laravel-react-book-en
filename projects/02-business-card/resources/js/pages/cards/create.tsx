import { Head } from '@inertiajs/react';
import CardController from '@/actions/App/Http/Controllers/CardController';
import CardForm from '@/components/card-form';
import Heading from '@/components/heading';
import type { PlanInfo } from '@/types';

export default function CardsCreate({ plan }: { plan: PlanInfo }) {
    return (
        <>
            <Head title="New card" />
            <div className="p-4">
                <Heading title="New card" description="Fill in your details and watch your card take shape on the right." />
                <CardForm plan={plan} />
            </div>
        </>
    );
}

CardsCreate.layout = {
    breadcrumbs: [
        { title: 'My cards', href: CardController.index() },
        { title: 'New card', href: CardController.create() },
    ],
};
