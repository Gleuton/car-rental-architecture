import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createBrand } from '@modules/brand/services/brandApi.js';
import { useBrandCreate } from '@modules/brand/composables/useBrandCreate.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { domainConflict, pendingRequest } from '../../../support/apiResponses.js';
import { fileSelection, imageFile } from '../../../support/fileSelection.js';
import { removeObjectUrlStubs, stubObjectUrls } from '../../../support/objectUrls.js';

vi.mock('@modules/brand/services/brandApi.js', () => ({ createBrand: vi.fn() }));

function sentForm() {
    return createBrand.mock.lastCall[0];
}

let onSuccess;

beforeEach(() => {
    stubObjectUrls();
    onSuccess = vi.fn();
    createBrand.mockResolvedValue({});
});

afterEach(() => {
    removeObjectUrlStubs();
    document.body.innerHTML = '';
});

describe('useBrandCreate', () => {
    it('starts with an empty form', () => {
        const { composable } = mountComposable(() => useBrandCreate());

        expect(composable.createFormPayload).toEqual({ name: '', image: null });
        expect(composable.isSubmittingCreateForm.value).toBe(false);
    });

    it('sends the name and the selected logo as a multipart form', async () => {
        const logo = imageFile('logo.png');
        const { composable } = mountComposable(() => useBrandCreate());
        composable.createFormPayload.name = 'Fiat';
        composable.handleCreateFormImage(fileSelection(logo));

        await composable.submitCreateForm();

        expect(sentForm().get('name')).toBe('Fiat');
        expect(sentForm().get('image')).toBe(logo);
    });

    it('sends the form without a logo when none was selected', async () => {
        const { composable } = mountComposable(() => useBrandCreate());
        composable.createFormPayload.name = 'Fiat';

        await composable.submitCreateForm();

        expect(sentForm().has('image')).toBe(false);
    });

    it('flags the form as submitting while the api answers', () => {
        createBrand.mockReturnValue(pendingRequest());
        const { composable } = mountComposable(() => useBrandCreate());

        composable.submitCreateForm();

        expect(composable.isSubmittingCreateForm.value).toBe(true);
    });

    it('clears the form, closes its modal and notifies the page after creating', async () => {
        const modal = openBootstrapModal('formCadBrand');
        const { composable } = mountComposable(() => useBrandCreate({ onSuccess }));
        composable.createFormPayload.name = 'Fiat';
        composable.handleCreateFormImage(fileSelection(imageFile('logo.png')));

        await composable.submitCreateForm();

        expect(composable.createFormPayload).toEqual({ name: '', image: null });
        expect(composable.previewCreateImage.value).toBeNull();
        expect(composable.isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).toHaveBeenCalledOnce();
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('creates without a modal on the page and without a success callback', async () => {
        const { composable } = mountComposable(() => useBrandCreate());

        await composable.submitCreateForm();

        expect(composable.alertsCreateForm.value).toEqual([]);
    });

    it('keeps the form open with the translated error when the creation fails', async () => {
        const modal = openBootstrapModal('formCadBrand');
        createBrand.mockRejectedValue(domainConflict('brand', 'ALREADY_EXISTS'));
        const { composable } = mountComposable(() => useBrandCreate({ onSuccess }));
        composable.createFormPayload.name = 'Fiat';

        await composable.submitCreateForm();

        expect(composable.alertsCreateForm.value).toEqual(['Já existe uma marca com esse nome.']);
        expect(composable.createFormPayload.name).toBe('Fiat');
        expect(composable.isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        createBrand.mockRejectedValueOnce(domainConflict('brand', 'ALREADY_EXISTS')).mockReturnValueOnce(pendingRequest());
        const { composable } = mountComposable(() => useBrandCreate());
        await composable.submitCreateForm();

        composable.submitCreateForm();

        expect(composable.alertsCreateForm.value).toEqual([]);
    });

    it('clears the form and its alerts on reset', async () => {
        createBrand.mockRejectedValue(domainConflict('brand', 'ALREADY_EXISTS'));
        const { composable } = mountComposable(() => useBrandCreate());
        composable.createFormPayload.name = 'Fiat';
        composable.handleCreateFormImage(fileSelection(imageFile('logo.png')));
        await composable.submitCreateForm();

        composable.resetCreateForm();

        expect(composable.createFormPayload).toEqual({ name: '', image: null });
        expect(composable.alertsCreateForm.value).toEqual([]);
        expect(composable.previewCreateImage.value).toBeNull();
    });
});
