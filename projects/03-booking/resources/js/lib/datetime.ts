/**
 * Date and time helpers. The server sends times in UTC (…Z);
 * we always show them in the business's time zone, so a customer
 * in another country also sees the appointment in the shop's local time.
 */
export const TIME_ZONE = 'America/New_York';

const fmt = (options: Intl.DateTimeFormatOptions) =>
    new Intl.DateTimeFormat('en-US', { timeZone: TIME_ZONE, ...options });

// 24-hour clock, to match the booking times ("09:00", "14:30")
export const formatTime = (iso: string) => fmt({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date(iso));

export const formatLongDate = (iso: string) =>
    fmt({ day: 'numeric', month: 'long', year: 'numeric', weekday: 'long' }).format(new Date(iso));

/** Shows a day such as "2026-11-23" as "Mon, Nov 23", without shifting time zones. */
export function formatDay(date: string, options: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'short', weekday: 'short' }) {
    return new Intl.DateTimeFormat('en-US', { timeZone: 'UTC', ...options }).format(new Date(`${date}T00:00:00Z`));
}

/** The day, and the minutes since midnight, of an ISO time in the business's time zone. */
export function localParts(iso: string): { date: string; minutes: number } {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-CA', {
            timeZone: TIME_ZONE,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })
            .formatToParts(new Date(iso))
            .map((p) => [p.type, p.value]),
    );

    return {
        date: `${parts.year}-${parts.month}-${parts.day}`,
        minutes: Number(parts.hour) * 60 + Number(parts.minute),
    };
}

/** "2026-11-23" + n days → "2026-11-24" */
export function addDays(date: string, days: number): string {
    const d = new Date(`${date}T00:00:00Z`);
    d.setUTCDate(d.getUTCDate() + days);
    return d.toISOString().slice(0, 10);
}

export const formatPrice = (value: string | number) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(Number(value));
