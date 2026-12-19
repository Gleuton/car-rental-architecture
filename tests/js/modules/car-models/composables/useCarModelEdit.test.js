import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { getModelCarDetailsByUuid, putModelCar } from '@modules/car-models/services/carModelApi.js';
import { useCarModelEdit } from '@modules/car-models/composables/useCarModelEdit.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { detailsResponse, domainConflict } from '../../../support/apiResponses.js';
import { fileSelection, imageFile } from '../../../support/fileSelection.js';
import { removeObjectUrlStubs, stubObjectUrls } from '../../../support/objectUrls.js';

vi.mock('@modules/car-models/services/carModelApi.js', () => ({ getModelCarDetailsByUuid: vi.fn(), putModelCar: vi.fn() }));

const uno = {
    uuid: 'model-uuid',
    brandUuid: 'brand-uuid',
    brandName: 'Fiat',
    name: 'Uno',
    image: 'models/uno.png',
    doorsNumber: 4,
    seatsNumber: 5,
    airbags: true,
    abs: true,
};

const editedUno = { uuid: 'model-uuid', brandUuid: 'brand-uuid', name: 'Uno Way', doorsNumber: 2, seatsNumber: 4, airbags: false, abs: true };

function sentFields() {
    return Object.fromEntries(putModelCar.mock.lastCall[1].entries());
}

let onSuccess;
let logError;

beforeEach(() => {
    stubObjectUrls();
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    onSuccess = vi.fn();
    getModelCarDetailsByUuid.mockResolvedValue(detailsResponse(uno));
    putModelCar.mockResolvedValue({});
});

afterEach(() => {
    removeObjectUrlStubs();
    document.body.innerHTML = '';
});

describe('getEditInfo', () => {
    it('fills the form with the car model and previews its current picture', async () => {
        const { composable } = mountComposable(() => useCarModelEdit());

        await composable.getEditInfo('model-uuid');

        expect(getModelCarDetailsByUuid).toHaveBeenCalledWith('model-uuid');
        expect(composable.editInfo).toEqual({
            uuid: 'model-uuid',
            brandUuid: 'brand-uuid',
            brandName: 'Fiat',
            name: 'Uno',
            img_url: '/storage/models/uno.png',
            image: null,
            doorsNumber: 4,
            seatsNumber: 5,
            airbags: true,
            abs: true,
        });
        expect(composable.previewEditImage.value).toBe('/storage/models/uno.png');
    });

    it('keeps the form empty and logs the error when the car model fails to load', async () => {
        const failure = new Error('Network Error');
        getModelCarDetailsByUuid.mockRejectedValue(failure);
        const { composable } = mountComposable(() => useCarModelEdit());

        await composable.getEditInfo('model-uuid');

        expect(composable.editInfo.uuid).toBeNull();
        expect(logError).toHaveBeenCalledWith(failure);
    });
});

describe('submitUpdate', () => {
    it('sends every field as a multipart form with the flags as 1 or 0', async () => {
        const { composable } = mountComposable(() => useCarModelEdit());

        await composable.submitUpdate(editedUno);

        expect(putModelCar).toHaveBeenCalledWith('model-uuid', expect.any(FormData));
        expect(sentFields()).toEqual({
            name: 'Uno Way',
            brand_uuid: 'brand-uuid',
            doors_number: '2',
            seats_number: '4',
            airbags: '0',
            abs: '1',
        });
    });

    it('sends an empty brand when the car model has none', async () => {
        const { composable } = mountComposable(() => useCarModelEdit());

        await composable.submitUpdate({ ...editedUno, brandUuid: null });

        expect(sentFields().brand_uuid).toBe('');
    });

    it('sends the new picture when one was selected', async () => {
        const newPicture = imageFile('uno-way.png');
        const { composable } = mountComposable(() => useCarModelEdit());
        composable.handleImageEditForm(fileSelection(newPicture));

        await composable.submitUpdate(editedUno);

        expect(sentFields().image).toBe(newPicture);
    });

    it('closes the modal, clears the brand and the picture and notifies the page after saving', async () => {
        const modal = openBootstrapModal();
        const { composable } = mountComposable(() => useCarModelEdit({ onSuccess }));
        await composable.getEditInfo('model-uuid');
        composable.handleImageEditForm(fileSelection(imageFile('uno-way.png')));

        await composable.submitUpdate(editedUno);

        expect(modal.hide).toHaveBeenCalledOnce();
        expect(composable.editInfo).toMatchObject({ image: null, brandName: '', brandUuid: null });
        expect(composable.previewEditImage.value).toBeNull();
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('shows the translated error and keeps the modal open when saving fails', async () => {
        const modal = openBootstrapModal();
        putModelCar.mockRejectedValue(domainConflict('car_model', 'NUMBER_OF_SETS'));
        const { composable } = mountComposable(() => useCarModelEdit({ onSuccess }));

        await composable.submitUpdate(editedUno);

        expect(composable.alertsEditForm.value).toEqual(['O número de assentos deve estar entre 2 e 7.']);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('saves without a success callback', async () => {
        const { composable } = mountComposable(() => useCarModelEdit());

        await composable.submitUpdate(editedUno);

        expect(composable.alertsEditForm.value).toEqual([]);
    });
});

describe('resetEditInfo', () => {
    it('discards the brand, the selected picture and the alerts', async () => {
        putModelCar.mockRejectedValue(domainConflict('car_model', 'NUMBER_OF_SETS'));
        const { composable } = mountComposable(() => useCarModelEdit());
        await composable.getEditInfo('model-uuid');
        composable.handleImageEditForm(fileSelection(imageFile('uno-way.png')));
        await composable.submitUpdate(editedUno);

        composable.resetEditInfo();

        expect(composable.editInfo).toMatchObject({ image: null, brandName: '', brandUuid: null });
        expect(composable.alertsEditForm.value).toEqual([]);
        expect(composable.previewEditImage.value).toBeNull();
    });
});
