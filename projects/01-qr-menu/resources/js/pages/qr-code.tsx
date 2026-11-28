import { Head } from '@inertiajs/react';
import { Check, Copy, Download, ExternalLink } from 'lucide-react';
import QrCodeController from '@/actions/App/Http/Controllers/QrCodeController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useClipboard } from '@/hooks/use-clipboard';

export default function QrCodePage({
    menuUrl,
    svg,
}: {
    menuUrl: string;
    svg: string;
}) {
    const [copiedText, copy] = useClipboard();

    return (
        <>
            <Head title="QR Code" />
            <div className="space-y-6 p-4">
                <Heading
                    title="Menu QR code"
                    description="Print this code and put it on the tables. Customers who scan it go straight to your menu."
                />
                <Card className="max-w-md">
                    <CardContent className="flex flex-col items-center gap-4">
                        {/* The server generated this SVG, so it is safe to render as HTML. */}
                        <div
                            className="rounded-lg bg-white p-2"
                            dangerouslySetInnerHTML={{ __html: svg }}
                        />
                        <code className="rounded bg-muted px-2 py-1 text-sm break-all">
                            {menuUrl}
                        </code>
                        <div className="flex flex-wrap justify-center gap-2">
                            <Button asChild>
                                <a href={QrCodeController.download().url}>
                                    <Download /> Download SVG
                                </a>
                            </Button>
                            <Button variant="outline" onClick={() => copy(menuUrl)}>
                                {copiedText === menuUrl ? <Check /> : <Copy />}
                                Copy link
                            </Button>
                            <Button variant="ghost" asChild>
                                <a href={menuUrl} target="_blank" rel="noreferrer">
                                    <ExternalLink /> Open menu
                                </a>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

QrCodePage.layout = {
    breadcrumbs: [{ title: 'QR Code', href: QrCodeController.show() }],
};
