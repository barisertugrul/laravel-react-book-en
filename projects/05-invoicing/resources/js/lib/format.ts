/**
 * We get two kinds of dates:
 * - A day: "2026-11-23" (invoice date, due date). No time; it must not shift with time zones.
 * - A moment: "2026-11-24T03:15:00.000000Z" (cancellation time). It's UTC; convert it to New York time.
 */
export const formatDate = (date: string) =>
    date.length === 10
        ? new Intl.DateTimeFormat('en-US', { dateStyle: 'medium', timeZone: 'UTC' }).format(new Date(date + 'T00:00:00Z'))
        : new Intl.DateTimeFormat('en-US', { dateStyle: 'medium', timeZone: 'America/New_York' }).format(new Date(date));

/** "2026-11" → "Nov 2026" */
export const formatMonth = (month: string) =>
    new Intl.DateTimeFormat('en-US', { month: 'short', year: 'numeric', timeZone: 'UTC' }).format(new Date(month + '-01T00:00:00Z'));
