import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createModelCar } from '@modules/car-models/services/carModelApi.js';
import { useCarModelCreate } from '@modules/car-models/composables/useCarModelCreate.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { domainConflict, pendingRequest } from '../../../support/apiResponses.js';
import { fileSelection, imageFile } from '../../../support/fileSelection.js';
import { removeObjectUrlStubs, stubObjectUrls } from '../../../support/objectUrls.js';

vi.mock('@modules/car-models/services/carModelApi.js', () => ({ createModelCar: vi.fn() }));

const defaultForm = {
    name: '',
    image: null,
    doors_number: 2,
    seats_number: 4,
    airbags: false,
    abs: false,
    brand_uuid: null,
};

function sentFields() {
    return Object.fromEntries(createModelCar.mock.lastCall[0].entries());
}

function fillForm(createFormPayload) {
    Object.assign(createFormPayload, {
        name: 'Uno',
        doors_number: 4,
        seats_number: 5,
        airbags: true,
        abs: false,
        brand_uuid: 'brand-uuid',
    });
}

let onSuccess;

beforeEach(() => {
    stubObjectUrls();
    onSuccess = vi.fn();
    createModelCar.mockResolvedValue({});
});

afterEach(() => {
    removeObjectUrlStubs();
    document.body.innerHTML = '';
});

describe('useCarModelCreate', () => {
    it('starts with two doors, four seats and no optional items', () => {
        const { composable } = mountComposable(() => useCarModelCreate());

        expect(composable.createFormPayload).toEqual(defaultForm);
    });

    it('sends every field as a multipart form with the flags as 1 or 0', async () => {
        const picture = imageFile('uno.png');
        const { composable } = mountComposable(() => useCarModelCreate());
        fillForm(composable.createFormPayload);
        composable.handleCreateFormImage(fileSelection(picture));

        await composable.submitCreateForm();

        expect(sentFields()).toEqual({
            name: 'Uno',
            image: picture,
            doors_number: '4',
            seats_number: '5',
            airbags: '1',
            abs: '0',
            brand_uuid: 'brand-uuid',
        });
    });

    it('leaves out the picture and the brand when they were not chosen', async () => {
        const { composable } = mountComposable(() => useCarModelCreate());

        await composable.submitCreateForm();

        expect(sentFields()).not.toHaveProperty('image');
        expect(sentFields()).not.toHaveProperty('brand_uuid');
    });

    it('flags the form as submitting while the api answers', () => {
        createModelCar.mockReturnValue(pendingRequest());
        const { composable } = mountComposable(() => useCarModelCreate());

        composable.submitCreateForm();

        expect(composable.isSubmittingCreateForm.value).toBe(true);
    });

    it('restores the defaults, closes its modal and notifies the page after creating', async () => {
        const modal = openBootstrapModal('formCadModel');
        const { composable } = mountComposable(() => useCarModelCreate({ onSuccess }));
        fillForm(composable.createFormPayload);
        composable.handleCreateFormImage(fileSelection(imageFile('uno.png')));

        await composable.submitCreateForm();

        expect(composable.createFormPayload).toEqual(defaultForm);
        expect(composable.previewCreateImage.value).toBeNull();
        expect(composable.isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).toHaveBeenCalledOnce();
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('creates without a modal on the page and without a success callback', async () => {
        const { composable } = mountComposable(() => useCarModelCreate());

        await composable.submitCreateForm();

        expect(composable.alertsCreateForm.value).toEqual([]);
    });

    it('keeps the form open with the translated error when the creation fails', async () => {
        const modal = openBootstrapModal('formCadModel');
        createModelCar.mockRejectedValue(domainConflict('car_model', 'DOORS_NUMBER'));
        const { composable } = mountComposable(() => useCarModelCreate({ onSuccess }));
        fillForm(composable.createFormPayload);

        await composable.submitCreateForm();

        expect(composable.alertsCreateForm.value).toEqual(['O número de portas deve estar entre 2 e 5.']);
        expect(composable.createFormPayload.name).toBe('Uno');
        expect(composable.isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        createModelCar.mockRejectedValueOnce(domainConflict('car_model', 'DOORS_NUMBER')).mockReturnValueOnce(pendingRequest());
        const { composable } = mountComposable(() => useCarModelCreate());
        await composable.submitCreateForm();

        composable.submitCreateForm();

        expect(composable.alertsCreateForm.value).toEqual([]);
    });

    it('restores the defaults and clears the alerts on reset', async () => {
        createModelCar.mockRejectedValue(domainConflict('car_model', 'DOORS_NUMBER'));
        const { composable } = mountComposable(() => useCarModelCreate());
        fillForm(composable.createFormPayload);
        composable.handleCreateFormImage(fileSelection(imageFile('uno.png')));
        await composable.submitCreateForm();

        composable.resetCreateForm();

        expect(composable.createFormPayload).toEqual(defaultForm);
        expect(composable.alertsCreateForm.value).toEqual([]);
        expect(composable.previewCreateImage.value).toBeNull();
    });
});
