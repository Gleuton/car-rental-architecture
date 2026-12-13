const CURRENCY_FORMATTER = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const CENTS_PER_REAL = 100;

export const RENTAL_STATUSES = {
    reserved: { label: 'Reservada', badge: 'text-bg-primary' },
    active: { label: 'Em andamento', badge: 'text-bg-warning' },
    returned: { label: 'Devolvida', badge: 'text-bg-success' },
    canceled: { label: 'Cancelada', badge: 'text-bg-secondary' },
};

export function formatCents(cents) {
    if (cents === null || cents === undefined) {
        return '';
    }

    return CURRENCY_FORMATTER.format(cents / CENTS_PER_REAL);
}

export function reaisToCents(reais) {
    return Math.round(Number(reais) * CENTS_PER_REAL);
}

export function centsToReais(cents) {
    return (cents / CENTS_PER_REAL).toFixed(2);
}

export function formatDateTime(apiDateTime) {
    if (!apiDateTime) {
        return '—';
    }

    const [date, time] = apiDateTime.split(' ');
    const [year, month, day] = date.split('-');

    return `${day}/${month}/${year} ${time.slice(0, 5)}`;
}

export function toApiDateTime(localDateTime) {
    if (!localDateTime) {
        return '';
    }

    return `${localDateTime.replace('T', ' ').slice(0, 16)}:00`;
}

export function toLocalDateTime(apiDateTime) {
    return (apiDateTime ?? '').replace(' ', 'T').slice(0, 16);
}

export function statusLabel(status) {
    return RENTAL_STATUSES[status]?.label ?? status;
}

export function statusBadge(status) {
    return RENTAL_STATUSES[status]?.badge ?? 'text-bg-light';
}
