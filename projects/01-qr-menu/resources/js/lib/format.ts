const usd = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
});

/** Shows a value such as "1250.5" as "$1,250.50". */
export function formatPrice(value: string | number): string {
    return usd.format(Number(value));
}
