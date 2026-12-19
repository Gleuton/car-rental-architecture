import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { getCarDetailsByUuid, putCar } from '@modules/car/services/carApi.js';
import { useCarEdit } from '@modules/car/composables/useCarEdit.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { detailsResponse, domainConflict } from '../../../support/apiResponses.js';

vi.mock('@modules/car/services/carApi.js', () => ({ getCarDetailsByUuid: vi.fn(), putCar: vi.fn() }));

const emptyForm = { uuid: null, brandName: '', carModelName: '', licensePlate: '', color: '', isAvailable: true };
const silverUno = {
    uuid: 'car-uuid',
    brandName: 'Fiat',
    carModelName: 'Uno',
    licensePlate: 'ABC1D23',
    color: 'Prata',
    isAvailable: false,
    km: 1500,
};
const editedCar = { uuid: 'car-uuid', licensePlate: 'XYZ9W87', color: 'Preto', isAvailable: true };

let onSuccess;
let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    onSuccess = vi.fn();
    getCarDetailsByUuid.mockResolvedValue(detailsResponse(silverUno));
    putCar.mockResolvedValue({});
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('getEditInfo', () => {
    it('fills the form with the car without its mileage', async () => {
        const { editInfo, getEditInfo } = useCarEdit();

        await getEditInfo('car-uuid');

        expect(getCarDetailsByUuid).toHaveBeenCalledWith('car-uuid');
        expect(editInfo).toEqual({
            uuid: 'car-uuid',
            brandName: 'Fiat',
            carModelName: 'Uno',
            licensePlate: 'ABC1D23',
            color: 'Prata',
            isAvailable: false,
        });
    });

    it('keeps the form empty and logs the error when the car fails to load', async () => {
        const failure = new Error('Network Error');
        getCarDetailsByUuid.mockRejectedValue(failure);
        const { editInfo, getEditInfo } = useCarEdit();

        await getEditInfo('car-uuid');

        expect(editInfo).toEqual(emptyForm);
        expect(logError).toHaveBeenCalledWith(failure);
    });
});

describe('submitUpdate', () => {
    it('sends only the editable fields in the api format', async () => {
        const { submitUpdate } = useCarEdit();

        await submitUpdate(editedCar);

        expect(putCar).toHaveBeenCalledExactlyOnceWith('car-uuid', {
            license_plate: 'XYZ9W87',
            color: 'Preto',
            is_available: true,
        });
    });

    it('closes the modal, clears the form and notifies the page after saving', async () => {
        const modal = openBootstrapModal();
        const { editInfo, getEditInfo, submitUpdate } = useCarEdit({ onSuccess });
        await getEditInfo('car-uuid');

        await submitUpdate(editedCar);

        expect(modal.hide).toHaveBeenCalledOnce();
        expect(editInfo).toEqual(emptyForm);
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('shows the translated error and keeps the modal open when saving fails', async () => {
        const modal = openBootstrapModal();
        putCar.mockRejectedValue(domainConflict('car', 'LICENSE_PLATE_TOO_SHORT'));
        const { alertsEditForm, submitUpdate } = useCarEdit({ onSuccess });

        await submitUpdate(editedCar);

        expect(alertsEditForm.value).toEqual(['A placa deve ter pelo menos 7 caracteres.']);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('saves without a success callback', async () => {
        const { alertsEditForm, submitUpdate } = useCarEdit();

        await submitUpdate(editedCar);

        expect(alertsEditForm.value).toEqual([]);
    });
});

describe('resetEditInfo', () => {
    it('clears the form and its alerts', async () => {
        putCar.mockRejectedValue(domainConflict('car', 'LICENSE_PLATE_TOO_SHORT'));
        const { alertsEditForm, editInfo, getEditInfo, resetEditInfo, submitUpdate } = useCarEdit();
        await getEditInfo('car-uuid');
        await submitUpdate(editedCar);

        resetEditInfo();

        expect(editInfo).toEqual(emptyForm);
        expect(alertsEditForm.value).toEqual([]);
    });
});
