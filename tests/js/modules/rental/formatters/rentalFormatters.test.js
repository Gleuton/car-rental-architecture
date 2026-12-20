import { describe, expect, it } from 'vitest';
import {
    centsToReais,
    formatCents,
    formatDateTime,
    reaisToCents,
    statusBadge,
    statusLabel,
    toApiDateTime,
    toLocalDateTime,
} from '@modules/rental/formatters/rentalFormatters.js';

const NO_BREAK_SPACE = '\u00a0';

describe('formatCents', () => {
    it('shows cents as brazilian reais', () => {
        expect(formatCents(123456)).toBe(`R$${NO_BREAK_SPACE}1.234,56`);
    });

    it('shows zero cents as a price', () => {
        expect(formatCents(0)).toBe(`R$${NO_BREAK_SPACE}0,00`);
    });

    it.each([null, undefined])('shows nothing for %s', (missingCents) => {
        expect(formatCents(missingCents)).toBe('');
    });
});

describe('reaisToCents', () => {
    it.each([
        ['150', 15000],
        ['19.99', 1999],
        ['0.1', 10],
        [0, 0],
    ])('converts %s reais into %i cents', (reais, expectedCents) => {
        expect(reaisToCents(reais)).toBe(expectedCents);
    });
});

describe('centsToReais', () => {
    it.each([
        [1999, '19.99'],
        [15000, '150.00'],
        [5, '0.05'],
        [0, '0.00'],
    ])('converts %i cents into %s reais for the form', (cents, expectedReais) => {
        expect(centsToReais(cents)).toBe(expectedReais);
    });
});

describe('formatDateTime', () => {
    it('shows an api date time in the brazilian format without seconds', () => {
        expect(formatDateTime('2026-12-19 08:05:59')).toBe('19/12/2026 08:05');
    });

    it.each([null, undefined, ''])('shows a dash for a missing date time (%s)', (missingDateTime) => {
        expect(formatDateTime(missingDateTime)).toBe('—');
    });
});

describe('toApiDateTime', () => {
    it('turns a datetime-local value into the api format', () => {
        expect(toApiDateTime('2026-12-19T08:05')).toBe('2026-12-19 08:05:00');
    });

    it('drops the seconds of the datetime-local value', () => {
        expect(toApiDateTime('2026-12-19T08:05:45')).toBe('2026-12-19 08:05:00');
    });

    it.each([null, undefined, ''])('sends nothing for a missing value (%s)', (missingValue) => {
        expect(toApiDateTime(missingValue)).toBe('');
    });
});

describe('toLocalDateTime', () => {
    it('turns an api date time into a datetime-local value', () => {
        expect(toLocalDateTime('2026-12-19 08:05:00')).toBe('2026-12-19T08:05');
    });

    it.each([null, undefined])('fills nothing for %s', (missingDateTime) => {
        expect(toLocalDateTime(missingDateTime)).toBe('');
    });
});

describe('rental status', () => {
    it.each([
        ['reserved', 'Reservada', 'text-bg-primary'],
        ['active', 'Em andamento', 'text-bg-warning'],
        ['returned', 'Devolvida', 'text-bg-success'],
        ['canceled', 'Cancelada', 'text-bg-secondary'],
    ])('shows %s as %s with the %s badge', (status, expectedLabel, expectedBadge) => {
        expect(statusLabel(status)).toBe(expectedLabel);
        expect(statusBadge(status)).toBe(expectedBadge);
    });

    it('shows an unknown status as it is with a neutral badge', () => {
        expect(statusLabel('archived')).toBe('archived');
        expect(statusBadge('archived')).toBe('text-bg-light');
    });
});
