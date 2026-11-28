import { Head } from '@inertiajs/react';
import ProductController from '@/actions/App/Http/Controllers/ProductController';
import Heading from '@/components/heading';
import ProductForm from '@/components/product-form';
import type { CategoryOption } from '@/types';

export default function ProductsCreate({
    categories,
}: {
    categories: CategoryOption[];
}) {
    return (
        <>
            <Head title="New product" />
            <div className="p-4">
                <Heading title="New product" description="Add a product to your menu." />
                <ProductForm categories={categories} />
            </div>
        </>
    );
}

ProductsCreate.layout = {
    breadcrumbs: [
        { title: 'Products', href: ProductController.index() },
        { title: 'New product', href: ProductController.create() },
    ],
};
