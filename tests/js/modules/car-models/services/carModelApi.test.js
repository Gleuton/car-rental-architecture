import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { loadWithFakeHttp } from '../../../support/loadWithFakeHttp.js';

let fakeHttp;
let carModelApi;

beforeEach(async () => {
    ({ fakeHttp, loadedModule: carModelApi } = await loadWithFakeHttp('@modules/car-models/services/carModelApi.js'));
});

afterEach(() => {
    fakeHttp.uninstall();
});

describe('carModelApi', () => {
    it('creates a car model with the multipart form', async () => {
        const form = new FormData();

        await carModelApi.createModelCar(form);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'post', url: '/api/car-models', body: form });
    });

    it('lists the first page of every brand by default', async () => {
        await carModelApi.listModelCar();

        expect(fakeHttp.lastRequest()).toMatchObject({ method: 'get', url: '/api/car-models' });
        expect(fakeHttp.lastRequest().params).toStrictEqual({ page: 1, search: '' });
    });

    it('lists the models of one brand matching the search', async () => {
        await carModelApi.listModelCar({ page: 2, search: 'uno', brandUuid: 'brand-uuid' });

        expect(fakeHttp.lastRequest().params).toEqual({ page: 2, search: 'uno', brand_uuid: 'brand-uuid' });
    });

    it('fetches the details of a car model', async () => {
        await carModelApi.getModelCarDetailsByUuid('model-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'get', url: '/api/car-models/model-uuid' });
    });

    it('updates a car model with the multipart form', async () => {
        const form = new FormData();

        await carModelApi.putModelCar('model-uuid', form);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'put', url: '/api/car-models/model-uuid', body: form });
    });

    it('deletes a car model', async () => {
        await carModelApi.deleteModelCarByUuid('model-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'delete', url: '/api/car-models/model-uuid' });
    });
});
