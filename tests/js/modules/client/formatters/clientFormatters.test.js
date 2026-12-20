import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { formatCpf, formatDate, formatPhone, isDriverLicenseExpired } from '@modules/client/formatters/clientFormatters.js';

describe('formatCpf', () => {
    it('masks the eleven digits of a cpf', () => {
        expect(formatCpf('12345678909')).toBe('123.456.789-09');
    });

    it.each([
        ['ten digits', '1234567890'],
        ['twelve digits', '123456789090'],
    ])('keeps a value with %s as it is', (_description, value) => {
        expect(formatCpf(value)).toBe(value);
    });

    it.each([null, undefined])('shows nothing for %s', (missingCpf) => {
        expect(formatCpf(missingCpf)).toBe('');
    });
});

describe('formatPhone', () => {
    it('masks a mobile number with eleven digits', () => {
        expect(formatPhone('11987654321')).toBe('(11) 98765-4321');
    });

    it('masks a landline number with ten digits', () => {
        expect(formatPhone('1133334444')).toBe('(11) 3333-4444');
    });

    it('keeps a number with another length as it is', () => {
        expect(formatPhone('987654321')).toBe('987654321');
    });

    it.each([null, undefined, ''])('shows a dash for a missing phone (%s)', (missingPhone) => {
        expect(formatPhone(missingPhone)).toBe('—');
    });
});

describe('formatDate', () => {
    it('shows an api date in the brazilian format', () => {
        expect(formatDate('2027-03-09')).toBe('09/03/2027');
    });

    it.each([null, undefined, ''])('shows nothing for a missing date (%s)', (missingDate) => {
        expect(formatDate(missingDate)).toBe('');
    });
});

describe('isDriverLicenseExpired', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date(2026, 11, 19, 23, 59));
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('considers a license that expired yesterday as expired', () => {
        expect(isDriverLicenseExpired('2026-12-18')).toBe(true);
    });

    it('accepts a license that expires today', () => {
        expect(isDriverLicenseExpired('2026-12-19')).toBe(false);
    });

    it('accepts a license that expires tomorrow', () => {
        expect(isDriverLicenseExpired('2026-12-20')).toBe(false);
    });

    it('compares dates across months with leading zeros', () => {
        vi.setSystemTime(new Date(2027, 0, 5, 0, 1));

        expect(isDriverLicenseExpired('2027-01-04')).toBe(true);
        expect(isDriverLicenseExpired('2027-01-05')).toBe(false);
    });

    it.each([null, undefined, ''])('does not flag a missing expiration (%s)', (missingDate) => {
        expect(isDriverLicenseExpired(missingDate)).toBe(false);
    });
});
