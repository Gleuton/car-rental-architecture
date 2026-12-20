import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { loadWithFakeHttp } from '../../../support/loadWithFakeHttp.js';

let fakeHttp;
let brandApi;

beforeEach(async () => {
    ({ fakeHttp, loadedModule: brandApi } = await loadWithFakeHttp('@modules/brand/services/brandApi.js'));
});

afterEach(() => {
    fakeHttp.uninstall();
});

describe('brandApi', () => {
    it('creates a brand with the multipart form', async () => {
        const form = new FormData();
        form.append('name', 'Fiat');

        await brandApi.createBrand(form);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'post', url: '/api/brands', params: undefined, body: form });
    });

    it('lists the first page without a search by default', async () => {
        await brandApi.listBrands();

        expect(fakeHttp.lastRequest()).toEqual({ method: 'get', url: '/api/brands', params: { page: 1, search: '' } });
    });

    it('lists the requested page filtered by name', async () => {
        await brandApi.listBrands({ page: 3, search: 'fi' });

        expect(fakeHttp.lastRequest().params).toEqual({ page: 3, search: 'fi' });
    });

    it('fetches the details of a brand', async () => {
        await brandApi.getBrandDetailsByUuid('brand-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'get', url: '/api/brands/brand-uuid' });
    });

    it('updates a brand with the multipart form', async () => {
        const form = new FormData();

        await brandApi.putBrand('brand-uuid', form);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'put', url: '/api/brands/brand-uuid', body: form });
    });

    it('deletes a brand', async () => {
        await brandApi.deleteBrandByUuid('brand-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'delete', url: '/api/brands/brand-uuid' });
    });
});
