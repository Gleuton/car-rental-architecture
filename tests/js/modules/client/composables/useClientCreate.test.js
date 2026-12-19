import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createClient } from '@modules/client/services/clientApi.js';
import { useClientCreate } from '@modules/client/composables/useClientCreate.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { domainConflict, pendingRequest } from '../../../support/apiResponses.js';

vi.mock('@modules/client/services/clientApi.js', () => ({ createClient: vi.fn() }));

const emptyForm = {
    name: '',
    cpf: '',
    email: '',
    phone: '',
    driver_license_number: '',
    driver_license_expires_at: '',
};
const ana = {
    name: 'Ana Souza',
    cpf: '12345678909',
    email: 'ana@example.com',
    phone: '11987654321',
    driver_license_number: '12345678901',
    driver_license_expires_at: '2030-01-31',
};

let onSuccess;

beforeEach(() => {
    onSuccess = vi.fn();
    createClient.mockResolvedValue({});
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('useClientCreate', () => {
    it('starts with an empty form and exposes the id of its modal', () => {
        const { createFormPayload, createModalId, isSubmittingCreateForm } = useClientCreate();

        expect(createFormPayload).toEqual(emptyForm);
        expect(createModalId).toBe('formCadClient');
        expect(isSubmittingCreateForm.value).toBe(false);
    });

    it('sends every field of the form', async () => {
        const { createFormPayload, submitCreateForm } = useClientCreate();
        Object.assign(createFormPayload, ana);

        await submitCreateForm();

        expect(createClient).toHaveBeenCalledExactlyOnceWith(ana);
    });

    it('sends a blank phone as null', async () => {
        const { createFormPayload, submitCreateForm } = useClientCreate();
        Object.assign(createFormPayload, { ...ana, phone: '' });

        await submitCreateForm();

        expect(createClient).toHaveBeenCalledWith({ ...ana, phone: null });
    });

    it('flags the form as submitting while the api answers', () => {
        createClient.mockReturnValue(pendingRequest());
        const { isSubmittingCreateForm, submitCreateForm } = useClientCreate();

        submitCreateForm();

        expect(isSubmittingCreateForm.value).toBe(true);
    });

    it('clears the form, closes its modal and notifies the page after creating', async () => {
        const modal = openBootstrapModal('formCadClient');
        const { createFormPayload, isSubmittingCreateForm, submitCreateForm } = useClientCreate({ onSuccess });
        Object.assign(createFormPayload, ana);

        await submitCreateForm();

        expect(createFormPayload).toEqual(emptyForm);
        expect(isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).toHaveBeenCalledOnce();
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('creates without a modal on the page and without a success callback', async () => {
        const { alertsCreateForm, submitCreateForm } = useClientCreate();

        await submitCreateForm();

        expect(alertsCreateForm.value).toEqual([]);
    });

    it('keeps the form open with the translated error when the creation fails', async () => {
        const modal = openBootstrapModal('formCadClient');
        createClient.mockRejectedValue(domainConflict('client', 'CPF_ALREADY_EXISTS'));
        const { alertsCreateForm, createFormPayload, isSubmittingCreateForm, submitCreateForm } = useClientCreate({ onSuccess });
        Object.assign(createFormPayload, ana);

        await submitCreateForm();

        expect(alertsCreateForm.value).toEqual(['Já existe um cliente com esse CPF.']);
        expect(createFormPayload).toEqual(ana);
        expect(isSubmittingCreateForm.value).toBe(false);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        createClient.mockRejectedValueOnce(domainConflict('client', 'CPF_ALREADY_EXISTS')).mockReturnValueOnce(pendingRequest());
        const { alertsCreateForm, submitCreateForm } = useClientCreate();
        await submitCreateForm();

        submitCreateForm();

        expect(alertsCreateForm.value).toEqual([]);
    });

    it('clears the form and its alerts on reset', async () => {
        createClient.mockRejectedValue(domainConflict('client', 'CPF_ALREADY_EXISTS'));
        const { alertsCreateForm, createFormPayload, resetCreateForm, submitCreateForm } = useClientCreate();
        Object.assign(createFormPayload, ana);
        await submitCreateForm();

        resetCreateForm();

        expect(createFormPayload).toEqual(emptyForm);
        expect(alertsCreateForm.value).toEqual([]);
    });
});
