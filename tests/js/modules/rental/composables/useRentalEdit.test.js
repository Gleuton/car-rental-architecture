import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { getRentalDetailsByUuid, putRental } from '@modules/rental/services/rentalApi.js';
import { useRentalEdit } from '@modules/rental/composables/useRentalEdit.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { detailsResponse, domainConflict, pendingRequest } from '../../../support/apiResponses.js';

vi.mock('@modules/rental/services/rentalApi.js', () => ({ getRentalDetailsByUuid: vi.fn(), putRental: vi.fn() }));

const emptyForm = { uuid: null, client_uuid: '', car_uuid: '', start_date: '', end_date: '', day_price: '' };
const reservedRental = {
    uuid: 'rental-uuid',
    clientUuid: 'client-uuid',
    carUuid: 'car-uuid',
    startDate: '2026-12-19 08:00:00',
    endDate: '2026-12-21 18:30:00',
    dayPriceCents: 14990,
    status: 'reserved',
};
const reservedRentalForm = {
    uuid: 'rental-uuid',
    client_uuid: 'client-uuid',
    car_uuid: 'car-uuid',
    start_date: '2026-12-19T08:00',
    end_date: '2026-12-21T18:30',
    day_price: '149.90',
};

let onSuccess;
let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    onSuccess = vi.fn();
    getRentalDetailsByUuid.mockResolvedValue(detailsResponse(reservedRental));
    putRental.mockResolvedValue({});
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('getEditInfo', () => {
    it('fills the form with the rental converted into the form format', async () => {
        const { editInfo, getEditInfo } = useRentalEdit();

        await getEditInfo('rental-uuid');

        expect(getRentalDetailsByUuid).toHaveBeenCalledWith('rental-uuid');
        expect(editInfo).toEqual(reservedRentalForm);
    });

    it('does not show the previous rental when the next one fails to load', async () => {
        const failure = new Error('Network Error');
        const { editInfo, getEditInfo } = useRentalEdit();
        await getEditInfo('rental-uuid');
        getRentalDetailsByUuid.mockRejectedValue(failure);

        await getEditInfo('another-uuid');

        expect(editInfo).toEqual(emptyForm);
        expect(logError).toHaveBeenCalledWith(failure);
    });
});

describe('submitUpdate', () => {
    it('sends the edited form converted into the api format', async () => {
        const { editInfo, getEditInfo, submitUpdate } = useRentalEdit();
        await getEditInfo('rental-uuid');
        editInfo.end_date = '2026-12-22T10:00';
        editInfo.day_price = '120';

        await submitUpdate();

        expect(putRental).toHaveBeenCalledExactlyOnceWith('rental-uuid', {
            client_uuid: 'client-uuid',
            car_uuid: 'car-uuid',
            start_date: '2026-12-19 08:00:00',
            end_date: '2026-12-22 10:00:00',
            day_price_cents: 12000,
        });
    });

    it('closes the modal, clears the form and notifies the page after saving', async () => {
        const modal = openBootstrapModal();
        const { editInfo, getEditInfo, submitUpdate } = useRentalEdit({ onSuccess });
        await getEditInfo('rental-uuid');

        await submitUpdate();

        expect(modal.hide).toHaveBeenCalledOnce();
        expect(editInfo).toEqual(emptyForm);
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('shows the translated error and keeps the form when saving fails', async () => {
        const modal = openBootstrapModal();
        putRental.mockRejectedValue(domainConflict('rental', 'CANNOT_EDIT'));
        const { alertsEditForm, editInfo, getEditInfo, submitUpdate } = useRentalEdit({ onSuccess });
        await getEditInfo('rental-uuid');

        await submitUpdate();

        expect(alertsEditForm.value).toEqual(['Só é possível editar uma locação reservada.']);
        expect(editInfo).toEqual(reservedRentalForm);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        putRental.mockRejectedValueOnce(domainConflict('rental', 'CANNOT_EDIT')).mockReturnValueOnce(pendingRequest());
        const { alertsEditForm, submitUpdate } = useRentalEdit();
        await submitUpdate();

        submitUpdate();

        expect(alertsEditForm.value).toEqual([]);
    });

    it('saves without a success callback', async () => {
        const { alertsEditForm, submitUpdate } = useRentalEdit();

        await submitUpdate();

        expect(alertsEditForm.value).toEqual([]);
    });
});

describe('resetEditInfo', () => {
    it('clears the form and its alerts', async () => {
        putRental.mockRejectedValue(domainConflict('rental', 'CANNOT_EDIT'));
        const { alertsEditForm, editInfo, getEditInfo, resetEditInfo, submitUpdate } = useRentalEdit();
        await getEditInfo('rental-uuid');
        await submitUpdate();

        resetEditInfo();

        expect(editInfo).toEqual(emptyForm);
        expect(alertsEditForm.value).toEqual([]);
    });
});
