import { Head, Link } from '@inertiajs/react';
import { ImageOff, Pencil, Plus, Trash2 } from 'lucide-react';
import ProductController from '@/actions/App/Http/Controllers/ProductController';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/format';
import type { Product } from '@/types';

export default function ProductsIndex({ products }: { products: Product[] }) {
    return (
        <>
            <Head title="Products" />
            <div className="space-y-4 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Products"
                        description="Every product on the menu, with its price."
                    />
                    <Button asChild>
                        <Link href={ProductController.create()}>
                            <Plus /> New product
                        </Link>
                    </Button>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="p-3 font-medium">Product</th>
                                <th className="p-3 font-medium">Category</th>
                                <th className="p-3 text-right font-medium">Price</th>
                                <th className="p-3 font-medium">Status</th>
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {products.map((product) => (
                                <tr key={product.id}>
                                    <td className="p-3">
                                        <div className="flex items-center gap-3">
                                            <div className="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-md bg-muted">
                                                {product.image_url ? (
                                                    <img
                                                        src={product.image_url}
                                                        alt=""
                                                        className="size-full object-cover"
                                                    />
                                                ) : (
                                                    <ImageOff className="size-4 text-muted-foreground" />
                                                )}
                                            </div>
                                            <span className="font-medium">
                                                {product.name}
                                            </span>
                                        </div>
                                    </td>
                                    <td className="p-3">{product.category?.name}</td>
                                    <td className="p-3 text-right tabular-nums">
                                        {formatPrice(product.price)}
                                    </td>
                                    <td className="p-3">
                                        {product.is_available ? (
                                            <Badge variant="secondary">Available</Badge>
                                        ) : (
                                            <Badge variant="outline">Sold out</Badge>
                                        )}
                                    </td>
                                    <td className="p-3">
                                        <div className="flex justify-end gap-1">
                                            <Button size="icon" variant="ghost" asChild>
                                                <Link
                                                    href={ProductController.edit(product.id)}
                                                    aria-label="Edit"
                                                >
                                                    <Pencil />
                                                </Link>
                                            </Button>
                                            <Button size="icon" variant="ghost" asChild>
                                                <Link
                                                    href={ProductController.destroy(product.id)}
                                                    as="button"
                                                    aria-label="Delete"
                                                    preserveScroll
                                                    onBefore={() =>
                                                        confirm(`Delete "${product.name}"?`)
                                                    }
                                                >
                                                    <Trash2 className="text-destructive" />
                                                </Link>
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Products', href: ProductController.index() }],
};
