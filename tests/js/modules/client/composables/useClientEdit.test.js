import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { getClientDetailsByUuid, putClient } from '@modules/client/services/clientApi.js';
import { useClientEdit } from '@modules/client/composables/useClientEdit.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { detailsResponse, domainConflict, pendingRequest } from '../../../support/apiResponses.js';

vi.mock('@modules/client/services/clientApi.js', () => ({ getClientDetailsByUuid: vi.fn(), putClient: vi.fn() }));

const emptyForm = {
    uuid: null,
    name: '',
    cpf: '',
    email: '',
    phone: '',
    driver_license_number: '',
    driver_license_expires_at: '',
};
const anaFromApi = {
    uuid: 'client-uuid',
    name: 'Ana Souza',
    cpf: '12345678909',
    email: 'ana@example.com',
    phone: '11987654321',
    driverLicenseNumber: '12345678901',
    driverLicenseExpiresAt: '2030-01-31',
};
const anaForm = {
    uuid: 'client-uuid',
    name: 'Ana Souza',
    cpf: '12345678909',
    email: 'ana@example.com',
    phone: '11987654321',
    driver_license_number: '12345678901',
    driver_license_expires_at: '2030-01-31',
};

let onSuccess;
let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    onSuccess = vi.fn();
    getClientDetailsByUuid.mockResolvedValue(detailsResponse(anaFromApi));
    putClient.mockResolvedValue({});
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('getEditInfo', () => {
    it('fills the form with the client in the api field names', async () => {
        const { editInfo, getEditInfo } = useClientEdit();

        await getEditInfo('client-uuid');

        expect(getClientDetailsByUuid).toHaveBeenCalledWith('client-uuid');
        expect(editInfo).toEqual(anaForm);
    });

    it('shows a client without phone as a blank phone field', async () => {
        getClientDetailsByUuid.mockResolvedValue(detailsResponse({ ...anaFromApi, phone: null }));
        const { editInfo, getEditInfo } = useClientEdit();

        await getEditInfo('client-uuid');

        expect(editInfo.phone).toBe('');
    });

    it('does not show the previous client when the next one fails to load', async () => {
        const failure = new Error('Network Error');
        const { editInfo, getEditInfo } = useClientEdit();
        await getEditInfo('client-uuid');
        getClientDetailsByUuid.mockRejectedValue(failure);

        await getEditInfo('another-uuid');

        expect(editInfo).toEqual(emptyForm);
        expect(logError).toHaveBeenCalledWith(failure);
    });
});

describe('submitUpdate', () => {
    it('sends the edited fields without the uuid in the body', async () => {
        const { editInfo, getEditInfo, submitUpdate } = useClientEdit();
        await getEditInfo('client-uuid');
        editInfo.email = 'ana.souza@example.com';

        await submitUpdate();

        const { uuid, ...expectedFields } = { ...anaForm, email: 'ana.souza@example.com' };
        expect(putClient).toHaveBeenCalledExactlyOnceWith(uuid, expectedFields);
    });

    it('sends a blank phone as null', async () => {
        const { editInfo, getEditInfo, submitUpdate } = useClientEdit();
        await getEditInfo('client-uuid');
        editInfo.phone = '';

        await submitUpdate();

        expect(putClient.mock.lastCall[1].phone).toBeNull();
    });

    it('closes the modal, clears the form and notifies the page after saving', async () => {
        const modal = openBootstrapModal();
        const { editInfo, getEditInfo, submitUpdate } = useClientEdit({ onSuccess });
        await getEditInfo('client-uuid');

        await submitUpdate();

        expect(modal.hide).toHaveBeenCalledOnce();
        expect(editInfo).toEqual(emptyForm);
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('shows the translated error and keeps the form when saving fails', async () => {
        const modal = openBootstrapModal();
        putClient.mockRejectedValue(domainConflict('client', 'INVALID_EMAIL'));
        const { alertsEditForm, editInfo, getEditInfo, submitUpdate } = useClientEdit({ onSuccess });
        await getEditInfo('client-uuid');

        await submitUpdate();

        expect(alertsEditForm.value).toEqual(['E-mail inválido.']);
        expect(editInfo).toEqual(anaForm);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        putClient.mockRejectedValueOnce(domainConflict('client', 'INVALID_EMAIL')).mockReturnValueOnce(pendingRequest());
        const { alertsEditForm, submitUpdate } = useClientEdit();
        await submitUpdate();

        submitUpdate();

        expect(alertsEditForm.value).toEqual([]);
    });

    it('saves without a success callback', async () => {
        const { alertsEditForm, submitUpdate } = useClientEdit();

        await submitUpdate();

        expect(alertsEditForm.value).toEqual([]);
    });
});

describe('resetEditInfo', () => {
    it('clears the form and its alerts', async () => {
        putClient.mockRejectedValue(domainConflict('client', 'INVALID_EMAIL'));
        const { alertsEditForm, editInfo, getEditInfo, resetEditInfo, submitUpdate } = useClientEdit();
        await getEditInfo('client-uuid');
        await submitUpdate();

        resetEditInfo();

        expect(editInfo).toEqual(emptyForm);
        expect(alertsEditForm.value).toEqual([]);
    });
});
