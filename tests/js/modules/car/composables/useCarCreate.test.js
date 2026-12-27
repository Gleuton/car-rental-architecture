import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createCar } from '@modules/car/services/carApi.js';
import { useCarCreate } from '@modules/car/composables/useCarCreate.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { domainConflict, pendingRequest } from '../../../support/apiResponses.js';

vi.mock('@modules/car/services/carApi.js', () => ({ createCar: vi.fn() }));

const defaultForm = { car_model_uuid: null, license_plate: '', color: '', is_available: true, km: 0 };
const filledForm = { car_model_uuid: 'model-uuid', license_plate: 'ABC1D23', color: 'Prata', is_available: false, km: 1500 };

let onSuccess;

beforeEach(() => {
    onSuccess = vi.fn();
    createCar.mockResolvedValue({});
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('useCarCreate', () => {
    it('starts with an available car with no mileage and exposes the id of its modal', () => {
        const { createFormPayload, createModalId, isSubmittingCreateForm } = useCarCreate();

        expect(createFormPayload).toEqual(defaultForm);
        expect(createModalId).toBe('formCadCar');
        expect(isSubmittingCreateForm.value).toBe(false);
    });

    it('sends every field of the form', async () => {
        const { createFormPayload, submitCreateForm } = useCarCreate();
        Object.assign(createFormPayload, filledForm);

        await submitCreateForm();

        expect(createCar).toHaveBeenCalledExactlyOnceWith(filledForm);
    });

    it('flags the form as submitting while the api answers', () => {
        createCar.mockReturnValue(pendingRequest());
        const { isSubmittingCreateForm, submitCreateForm } = useCarCreate();

        submitCreateForm();

        expect(isSubmittingCreateForm.value).toBe(true);
    });

    it('restores the defaults, closes its modal and notifies the page after creating', async () => {
        const modal = openBootstrapModal('formCadCar');
        const { createFormPayload, isSubmittingCreateForm, submitCreateForm } = useCarCreate({ onSuccess });
        Object.assign(createFormPayload, filledForm);

        await submitCreateForm();

        expect(createFormPayload).toEqual(defaultForm);
        expect(isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).toHaveBeenCalledOnce();
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('creates without a modal on the page and without a success callback', async () => {
        const { alertsCreateForm, submitCreateForm } = useCarCreate();

        await submitCreateForm();

        expect(alertsCreateForm.value).toEqual([]);
    });

    it('keeps the form open with the translated error when the creation fails', async () => {
        const modal = openBootstrapModal('formCadCar');
        createCar.mockRejectedValue(domainConflict('car', 'ALREADY_EXISTS'));
        const { alertsCreateForm, createFormPayload, isSubmittingCreateForm, submitCreateForm } = useCarCreate({ onSuccess });
        Object.assign(createFormPayload, filledForm);

        await submitCreateForm();

        expect(alertsCreateForm.value).toEqual(['Já existe um carro com essa placa.']);
        expect(createFormPayload).toEqual(filledForm);
        expect(isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        createCar.mockRejectedValueOnce(domainConflict('car', 'ALREADY_EXISTS')).mockReturnValueOnce(pendingRequest());
        const { alertsCreateForm, submitCreateForm } = useCarCreate();
        await submitCreateForm();

        submitCreateForm();

        expect(alertsCreateForm.value).toEqual([]);
    });

    it('restores the defaults and clears the alerts on reset', async () => {
        createCar.mockRejectedValue(domainConflict('car', 'ALREADY_EXISTS'));
        const { alertsCreateForm, createFormPayload, resetCreateForm, submitCreateForm } = useCarCreate();
        Object.assign(createFormPayload, filledForm);
        await submitCreateForm();

        resetCreateForm();

        expect(createFormPayload).toEqual(defaultForm);
        expect(alertsCreateForm.value).toEqual([]);
    });
});
