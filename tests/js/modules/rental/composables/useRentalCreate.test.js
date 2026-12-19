import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createRental } from '@modules/rental/services/rentalApi.js';
import { toRentalPayload, useRentalCreate } from '@modules/rental/composables/useRentalCreate.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { domainConflict, pendingRequest } from '../../../support/apiResponses.js';

vi.mock('@modules/rental/services/rentalApi.js', () => ({ createRental: vi.fn() }));

const emptyForm = { client_uuid: '', car_uuid: '', start_date: '', end_date: '', day_price: '' };
const weekendRental = {
    client_uuid: 'client-uuid',
    car_uuid: 'car-uuid',
    start_date: '2026-12-19T08:00',
    end_date: '2026-12-21T18:30',
    day_price: '149.90',
};
const weekendRentalPayload = {
    client_uuid: 'client-uuid',
    car_uuid: 'car-uuid',
    start_date: '2026-12-19 08:00:00',
    end_date: '2026-12-21 18:30:00',
    day_price_cents: 14990,
};

let onSuccess;

beforeEach(() => {
    onSuccess = vi.fn();
    createRental.mockResolvedValue({});
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('toRentalPayload', () => {
    it('converts the form dates and the day price into the api format', () => {
        expect(toRentalPayload(weekendRental)).toEqual(weekendRentalPayload);
    });

    it('leaves out the fields that are not part of the rental', () => {
        expect(toRentalPayload({ ...weekendRental, uuid: 'rental-uuid' })).toEqual(weekendRentalPayload);
    });
});

describe('useRentalCreate', () => {
    it('starts with an empty form and exposes the id of its modal', () => {
        const { createFormPayload, createModalId, isSubmittingCreateForm } = useRentalCreate();

        expect(createFormPayload).toEqual(emptyForm);
        expect(createModalId).toBe('formCadRental');
        expect(isSubmittingCreateForm.value).toBe(false);
    });

    it('sends the form converted into the api format', async () => {
        const { createFormPayload, submitCreateForm } = useRentalCreate();
        Object.assign(createFormPayload, weekendRental);

        await submitCreateForm();

        expect(createRental).toHaveBeenCalledExactlyOnceWith(weekendRentalPayload);
    });

    it('flags the form as submitting while the api answers', () => {
        createRental.mockReturnValue(pendingRequest());
        const { isSubmittingCreateForm, submitCreateForm } = useRentalCreate();

        submitCreateForm();

        expect(isSubmittingCreateForm.value).toBe(true);
    });

    it('clears the form, closes its modal and notifies the page after creating', async () => {
        const modal = openBootstrapModal('formCadRental');
        const { createFormPayload, isSubmittingCreateForm, submitCreateForm } = useRentalCreate({ onSuccess });
        Object.assign(createFormPayload, weekendRental);

        await submitCreateForm();

        expect(createFormPayload).toEqual(emptyForm);
        expect(isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).toHaveBeenCalledOnce();
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('creates without a modal on the page and without a success callback', async () => {
        const { alertsCreateForm, submitCreateForm } = useRentalCreate();

        await submitCreateForm();

        expect(alertsCreateForm.value).toEqual([]);
    });

    it('keeps the form open with the translated error when the creation fails', async () => {
        const modal = openBootstrapModal('formCadRental');
        createRental.mockRejectedValue(domainConflict('rental', 'CAR_ALREADY_RENTED_IN_PERIOD'));
        const { alertsCreateForm, createFormPayload, isSubmittingCreateForm, submitCreateForm } = useRentalCreate({ onSuccess });
        Object.assign(createFormPayload, weekendRental);

        await submitCreateForm();

        expect(alertsCreateForm.value).toEqual([
            'O carro já está reservado ou em preparação nesse período (mínimo de 2h entre locações).',
        ]);
        expect(createFormPayload).toEqual(weekendRental);
        expect(isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        createRental.mockRejectedValueOnce(domainConflict('rental', 'CAR_UNAVAILABLE')).mockReturnValueOnce(pendingRequest());
        const { alertsCreateForm, submitCreateForm } = useRentalCreate();
        await submitCreateForm();

        submitCreateForm();

        expect(alertsCreateForm.value).toEqual([]);
    });

    it('clears the form and its alerts on reset', async () => {
        createRental.mockRejectedValue(domainConflict('rental', 'CAR_UNAVAILABLE'));
        const { alertsCreateForm, createFormPayload, resetCreateForm, submitCreateForm } = useRentalCreate();
        Object.assign(createFormPayload, weekendRental);
        await submitCreateForm();

        resetCreateForm();

        expect(createFormPayload).toEqual(emptyForm);
        expect(alertsCreateForm.value).toEqual([]);
    });
});
