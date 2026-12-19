import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { loadWithFakeHttp } from '../../../support/loadWithFakeHttp.js';

let fakeHttp;
let rentalApi;

const rentalPayload = { car_uuid: 'car-uuid', client_uuid: 'client-uuid', start_date: '2026-12-20 10:00:00' };

beforeEach(async () => {
    ({ fakeHttp, loadedModule: rentalApi } = await loadWithFakeHttp('@modules/rental/services/rentalApi.js'));
});

afterEach(() => {
    fakeHttp.uninstall();
});

describe('rentalApi', () => {
    it('creates a rental with a json payload', async () => {
        await rentalApi.createRental(rentalPayload);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'post', url: '/api/rentals', body: rentalPayload });
    });

    it('lists the first page by default', async () => {
        await rentalApi.listRentals();

        expect(fakeHttp.lastRequest()).toMatchObject({ method: 'get', url: '/api/rentals' });
        expect(fakeHttp.lastRequest().params).toStrictEqual({ page: 1 });
    });

    it('forwards every filter with the requested page', async () => {
        await rentalApi.listRentals({ page: 2, status: 'active', client_uuid: 'client-uuid' });

        expect(fakeHttp.lastRequest().params).toEqual({ page: 2, status: 'active', client_uuid: 'client-uuid' });
    });

    it('fetches the details of a rental', async () => {
        await rentalApi.getRentalDetailsByUuid('rental-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'get', url: '/api/rentals/rental-uuid' });
    });

    it('updates a rental with a json payload', async () => {
        await rentalApi.putRental('rental-uuid', rentalPayload);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'put', url: '/api/rentals/rental-uuid', body: rentalPayload });
    });

    it('deletes a rental', async () => {
        await rentalApi.deleteRentalByUuid('rental-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'delete', url: '/api/rentals/rental-uuid' });
    });

    it.each([
        ['picks up', 'pickUpRental', 'pick-up'],
        ['cancels', 'cancelRental', 'cancel'],
    ])('%s a rental without a payload', async (_action, functionName, lifecycleStep) => {
        await rentalApi[functionName]('rental-uuid');

        expect(fakeHttp.lastRequest()).toEqual({ method: 'post', url: `/api/rentals/rental-uuid/${lifecycleStep}`, body: undefined });
    });

    it('returns a rental with the final km', async () => {
        await rentalApi.returnRental('rental-uuid', 15230);

        expect(fakeHttp.lastRequest()).toEqual({ method: 'post', url: '/api/rentals/rental-uuid/return', body: { final_km: 15230 } });
    });
});
