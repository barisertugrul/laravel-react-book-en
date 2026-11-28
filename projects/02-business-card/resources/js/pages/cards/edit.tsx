import { Head } from '@inertiajs/react';
import CardController from '@/actions/App/Http/Controllers/CardController';
import CardForm from '@/components/card-form';
import Heading from '@/components/heading';
import type { Card, PlanInfo } from '@/types';

export default function CardsEdit({ card, plan }: { card: Card; plan: PlanInfo }) {
    return (
        <>
            <Head title={`Edit ${card.full_name}`} />
            <div className="p-4">
                <Heading title="Edit card" description={card.public_url} />
                <CardForm card={card} plan={plan} />
            </div>
        </>
    );
}

CardsEdit.layout = {
    breadcrumbs: [
        { title: 'My cards', href: CardController.index() },
        { title: 'Edit', href: CardController.index() },
    ],
};
