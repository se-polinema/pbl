/** A date column as "11 Jan 2027"; read as UTC, so the day never shifts with the viewer's zone. */
export function formatDate(value) {
    if (!value) return '';

    return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' });
}
