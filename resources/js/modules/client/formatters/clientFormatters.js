const CPF_PATTERN = /^(\d{3})(\d{3})(\d{3})(\d{2})$/;
const LANDLINE_PATTERN = /^(\d{2})(\d{4})(\d{4})$/;
const MOBILE_PATTERN = /^(\d{2})(\d{5})(\d{4})$/;

export function formatCpf(cpf) {
    return (cpf ?? '').replace(CPF_PATTERN, '$1.$2.$3-$4');
}

export function formatPhone(phone) {
    if (!phone) {
        return '—';
    }

    return phone.replace(MOBILE_PATTERN, '($1) $2-$3').replace(LANDLINE_PATTERN, '($1) $2-$3');
}

export function formatDate(isoDate) {
    if (!isoDate) {
        return '';
    }

    const [year, month, day] = isoDate.split('-');

    return `${day}/${month}/${year}`;
}

function todayAsIsoDate() {
    const today = new Date();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');

    return `${today.getFullYear()}-${month}-${day}`;
}

export function isDriverLicenseExpired(expiresAt) {
    return Boolean(expiresAt) && expiresAt < todayAsIsoDate();
}
