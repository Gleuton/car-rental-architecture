import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { loadWithFakeHttp } from '../../../support/loadWithFakeHttp.js';

let fakeHttp;
let clientApi;

const clientPayload = { name: 'Ana', cpf: '12345678909', email: 'ana@example.com' };

beforeEach(async () => {
    ({ fakeHttp, loadedModule: clientApi } = await loadWithFakeHttp('@modules/client/services/clientApi.js'));
});

afterEach(() => {
    fakeHttp.uninstall();
});

describe('clientApi', () => {
    it('creates a client with a json payload', async () => {
        await clientApi.createClient(clientPayload);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'post', url: '/api/clients', body: clientPayload });
    });

    it('lists the first page without a search by default', async () => {
        await clientApi.listClients();

        expect(fakeHttp.lastRequest()).toMatchObject({ method: 'get', url: '/api/clients' });
        expect(fakeHttp.lastRequest().params).toEqual({ page: 1, search: '' });
    });

    it('lists the requested page with the search and the page size', async () => {
        await clientApi.listClients({ page: 4, search: 'ana', perPage: 100 });

        expect(fakeHttp.lastRequest().params).toEqual({ page: 4, search: 'ana', per_page: 100 });
    });

    it('fetches the details of a client', async () => {
        await clientApi.getClientDetailsByUuid('client-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'get', url: '/api/clients/client-uuid' });
    });

    it('updates a client with a json payload', async () => {
        await clientApi.putClient('client-uuid', clientPayload);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'put', url: '/api/clients/client-uuid', body: clientPayload });
    });

    it('deletes a client', async () => {
        await clientApi.deleteClientByUuid('client-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'delete', url: '/api/clients/client-uuid' });
    });
});
