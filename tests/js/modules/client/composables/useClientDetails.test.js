import { beforeEach, describe, expect, it, vi } from 'vitest';
import { getClientDetailsByUuid } from '@modules/client/services/clientApi.js';
import { useClientDetails } from '@modules/client/composables/useClientDetails.js';
import { detailsResponse } from '../../../support/apiResponses.js';

vi.mock('@modules/client/services/clientApi.js', () => ({ getClientDetailsByUuid: vi.fn() }));

const emptyDetails = {
    uuid: null,
    name: '',
    cpf: '',
    email: '',
    phone: null,
    driverLicenseNumber: '',
    driverLicenseExpiresAt: '',
};
const ana = {
    uuid: 'client-uuid',
    name: 'Ana Souza',
    cpf: '12345678909',
    email: 'ana@example.com',
    phone: '11987654321',
    driverLicenseNumber: '12345678901',
    driverLicenseExpiresAt: '2030-01-31',
};

let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    getClientDetailsByUuid.mockResolvedValue(detailsResponse(ana));
});

describe('useClientDetails', () => {
    it('loads every detail of the client', async () => {
        const { detailsClient, getDetailsInfo } = useClientDetails();

        await getDetailsInfo('client-uuid');

        expect(getClientDetailsByUuid).toHaveBeenCalledWith('client-uuid');
        expect(detailsClient).toEqual(ana);
    });

    it('does not show the previous client when the next one fails to load', async () => {
        const failure = new Error('Network Error');
        const { detailsClient, getDetailsInfo } = useClientDetails();
        await getDetailsInfo('client-uuid');
        getClientDetailsByUuid.mockRejectedValue(failure);

        await getDetailsInfo('another-uuid');

        expect(detailsClient).toEqual(emptyDetails);
        expect(logError).toHaveBeenCalledWith(failure);
    });

    it('clears the details on reset', async () => {
        const { detailsClient, getDetailsInfo, resetDetailsInfo } = useClientDetails();
        await getDetailsInfo('client-uuid');

        resetDetailsInfo();

        expect(detailsClient).toEqual(emptyDetails);
    });
});
