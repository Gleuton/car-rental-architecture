import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { getBrandDetailsByUuid, putBrand } from '@modules/brand/services/brandApi.js';
import { useBrandEdit } from '@modules/brand/composables/useBrandEdit.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { detailsResponse, domainConflict } from '../../../support/apiResponses.js';
import { fileSelection, imageFile } from '../../../support/fileSelection.js';
import { removeObjectUrlStubs, stubObjectUrls } from '../../../support/objectUrls.js';

vi.mock('@modules/brand/services/brandApi.js', () => ({ getBrandDetailsByUuid: vi.fn(), putBrand: vi.fn() }));

const fiat = { uuid: 'brand-uuid', name: 'Fiat', image: 'brands/fiat.png' };

function sentForm() {
    return putBrand.mock.lastCall[1];
}

let onSuccess;
let logError;

beforeEach(() => {
    stubObjectUrls();
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    onSuccess = vi.fn();
    getBrandDetailsByUuid.mockResolvedValue(detailsResponse(fiat));
    putBrand.mockResolvedValue({});
});

afterEach(() => {
    removeObjectUrlStubs();
    document.body.innerHTML = '';
});

describe('getEditInfo', () => {
    it('fills the form with the brand and previews its current logo', async () => {
        const { composable } = mountComposable(() => useBrandEdit());

        await composable.getEditInfo('brand-uuid');

        expect(getBrandDetailsByUuid).toHaveBeenCalledWith('brand-uuid');
        expect(composable.editInfo).toMatchObject({ uuid: 'brand-uuid', name: 'Fiat', img_url: '/storage/brands/fiat.png' });
        expect(composable.previewEditImage.value).toBe('/storage/brands/fiat.png');
    });

    it('keeps the form empty and logs the error when the brand fails to load', async () => {
        const failure = new Error('Network Error');
        getBrandDetailsByUuid.mockRejectedValue(failure);
        const { composable } = mountComposable(() => useBrandEdit());

        await composable.getEditInfo('brand-uuid');

        expect(composable.editInfo.uuid).toBeNull();
        expect(logError).toHaveBeenCalledWith(failure);
    });
});

describe('submitUpdate', () => {
    it('sends the new name without a logo when the logo was kept', async () => {
        const { composable } = mountComposable(() => useBrandEdit());

        await composable.submitUpdate({ uuid: 'brand-uuid', name: 'Fiat Novo' });

        expect(putBrand).toHaveBeenCalledWith('brand-uuid', expect.any(FormData));
        expect(sentForm().get('name')).toBe('Fiat Novo');
        expect(sentForm().has('image')).toBe(false);
    });

    it('sends the new logo when one was selected', async () => {
        const newLogo = imageFile('new-logo.png');
        const { composable } = mountComposable(() => useBrandEdit());
        composable.handleImageEditForm(fileSelection(newLogo));

        await composable.submitUpdate({ uuid: 'brand-uuid', name: 'Fiat' });

        expect(sentForm().get('image')).toBe(newLogo);
    });

    it('closes the modal, clears the selected logo and notifies the page after saving', async () => {
        const modal = openBootstrapModal();
        const { composable } = mountComposable(() => useBrandEdit({ onSuccess }));
        composable.handleImageEditForm(fileSelection(imageFile('new-logo.png')));

        await composable.submitUpdate({ uuid: 'brand-uuid', name: 'Fiat' });

        expect(modal.hide).toHaveBeenCalledOnce();
        expect(composable.editInfo.image).toBeNull();
        expect(composable.previewEditImage.value).toBeNull();
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('shows the translated error and keeps the modal open when saving fails', async () => {
        const modal = openBootstrapModal();
        putBrand.mockRejectedValue(domainConflict('brand', 'NAME_TOO_SHORT'));
        const { composable } = mountComposable(() => useBrandEdit({ onSuccess }));

        await composable.submitUpdate({ uuid: 'brand-uuid', name: 'Fi' });

        expect(composable.alertsEditForm.value).toEqual(['O nome da marca precisa ter pelo menos 3 caracteres.']);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('saves without a success callback', async () => {
        const { composable } = mountComposable(() => useBrandEdit());

        await composable.submitUpdate({ uuid: 'brand-uuid', name: 'Fiat' });

        expect(composable.alertsEditForm.value).toEqual([]);
    });
});

describe('resetEditInfo', () => {
    it('discards the selected logo and the alerts', async () => {
        putBrand.mockRejectedValue(domainConflict('brand', 'NAME_TOO_SHORT'));
        const { composable } = mountComposable(() => useBrandEdit());
        composable.handleImageEditForm(fileSelection(imageFile('new-logo.png')));
        await composable.submitUpdate({ uuid: 'brand-uuid', name: 'Fi' });

        composable.resetEditInfo();

        expect(composable.editInfo.image).toBeNull();
        expect(composable.alertsEditForm.value).toEqual([]);
        expect(composable.previewEditImage.value).toBeNull();
    });
});
