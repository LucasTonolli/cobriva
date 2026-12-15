const DISPLAY_TIMEZONE = 'America/Sao_Paulo';

/**
 * Format an amount in cents as R$ 1.234,56, using only integer arithmetic.
 */
export function formatMoney(cents: number): string {
    const sign = cents < 0 ? '-' : '';
    const absolute = Math.abs(cents);
    const reais = Math.trunc(absolute / 100)
        .toString()
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const centavos = (absolute % 100).toString().padStart(2, '0');

    return `${sign}R$ ${reais},${centavos}`;
}

/**
 * Format a calendar date (YYYY-MM-DD) as dd/mm/aaaa, without timezone conversion.
 */
export function formatDate(date: string): string {
    const [year, month, day] = date.split('-');

    return `${day}/${month}/${year}`;
}

/**
 * Format an ISO 8601 moment as dd/mm/aaaa HH:mm in São Paulo time.
 */
export function formatDateTime(moment: string): string {
    const parts = new Intl.DateTimeFormat('pt-BR', {
        timeZone: DISPLAY_TIMEZONE,
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).formatToParts(new Date(moment));

    const part = (type: Intl.DateTimeFormatPartTypes): string =>
        parts.find((item) => item.type === type)?.value ?? '';

    return `${part('day')}/${part('month')}/${part('year')} ${part('hour')}:${part('minute')}`;
}

/**
 * Convert a local Date picked in a calendar to YYYY-MM-DD.
 */
export function toDateString(date: Date): string {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

/**
 * Convert YYYY-MM-DD to a local Date for a calendar input.
 */
export function fromDateString(date: string): Date {
    const [year, month, day] = date.split('-').map(Number);

    return new Date(year, month - 1, day);
}
