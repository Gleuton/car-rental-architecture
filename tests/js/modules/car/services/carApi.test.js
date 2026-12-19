import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { loadWithFakeHttp } from '../../../support/loadWithFakeHttp.js';

let fakeHttp;
let carApi;

const carPayload = { license_plate: 'ABC1D23', color: 'Prata', km: 0, car_model_uuid: 'model-uuid' };

beforeEach(async () => {
    ({ fakeHttp, loadedModule: carApi } = await loadWithFakeHttp('@modules/car/services/carApi.js'));
});

afterEach(() => {
    fakeHttp.uninstall();
});

describe('carApi', () => {
    it('creates a car with a json payload', async () => {
        await carApi.createCar(carPayload);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'post', url: '/api/cars', body: carPayload });
    });

    it('lists the first page without a license plate filter by default', async () => {
        await carApi.listCars();

        expect(fakeHttp.lastRequest()).toMatchObject({ method: 'get', url: '/api/cars' });
        expect(fakeHttp.lastRequest().params).toEqual({ page: 1, license_plate: '' });
    });

    it('sends the search as the license plate filter with the page size', async () => {
        await carApi.listCars({ page: 2, search: 'ABC', perPage: 100 });

        expect(fakeHttp.lastRequest().params).toEqual({ page: 2, license_plate: 'ABC', per_page: 100 });
    });

    it('fetches the details of a car', async () => {
        await carApi.getCarDetailsByUuid('car-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'get', url: '/api/cars/car-uuid' });
    });

    it('updates a car with a json payload', async () => {
        await carApi.putCar('car-uuid', carPayload);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'put', url: '/api/cars/car-uuid', body: carPayload });
    });

    it('deletes a car', async () => {
        await carApi.deleteCarByUuid('car-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'delete', url: '/api/cars/car-uuid' });
    });
});
