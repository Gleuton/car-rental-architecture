import { beforeEach, describe, expect, it, vi } from 'vitest';
import { getClientDetailsByUuid, listClients } from '@modules/client/services/clientApi.js';
import { getCarDetailsByUuid, listCars } from '@modules/car/services/carApi.js';
import { useRentalLookups } from '@modules/rental/composables/useRentalLookups.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { flushPromises } from '../../../support/flushPromises.js';
import { detailsResponse } from '../../../support/apiResponses.js';

vi.mock('@modules/client/services/clientApi.js', () => ({ listClients: vi.fn(), getClientDetailsByUuid: vi.fn() }));
vi.mock('@modules/car/services/carApi.js', () => ({ listCars: vi.fn(), getCarDetailsByUuid: vi.fn() }));

const ana = { uuid: 'ana-uuid', name: 'Ana Souza' };
const bruno = { uuid: 'bruno-uuid', name: 'Bruno Lima' };
const silverUno = { uuid: 'uno-uuid', licensePlate: 'ABC1D23', brandName: 'Fiat', carModelName: 'Uno' };
const blackGol = { uuid: 'gol-uuid', licensePlate: 'XYZ9W87', brandName: 'Volkswagen', carModelName: 'Gol' };

function pageOf(items) {
    return { data: { data: items, meta: { current_page: 1 } } };
}

async function mountLookups() {
    const { composable } = mountComposable(() => useRentalLookups());
    await flushPromises();

    return composable;
}

let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    listClients.mockResolvedValue(pageOf([ana]));
    listCars.mockResolvedValue(pageOf([silverUno]));
    getClientDetailsByUuid.mockResolvedValue(detailsResponse(bruno));
    getCarDetailsByUuid.mockResolvedValue(detailsResponse(blackGol));
});

describe('options for the rental form', () => {
    it('loads up to one hundred clients and cars as soon as it is mounted', async () => {
        const lookups = await mountLookups();

        expect(listClients).toHaveBeenCalledExactlyOnceWith({ page: 1, perPage: 100 });
        expect(listCars).toHaveBeenCalledExactlyOnceWith({ page: 1, perPage: 100 });
        expect(lookups.clients.value).toEqual([ana]);
        expect(lookups.cars.value).toEqual([silverUno]);
    });

    it('describes a car by its plate, brand and model', async () => {
        const lookups = await mountLookups();

        expect(lookups.carLabelOf(silverUno)).toBe('ABC1D23 · Fiat Uno');
    });

    it('logs the error when the options fail to load', async () => {
        const failure = new Error('Network Error');
        listCars.mockRejectedValue(failure);

        await mountLookups();

        expect(logError).toHaveBeenCalledWith(failure);
    });
});

describe('names shown in the rental list', () => {
    it('names the clients and cars already loaded without asking the api again', async () => {
        const lookups = await mountLookups();

        expect(lookups.clientName('ana-uuid')).toBe('Ana Souza');
        expect(lookups.carLabel('uno-uuid')).toBe('ABC1D23 · Fiat Uno');
        expect(getClientDetailsByUuid).not.toHaveBeenCalled();
        expect(getCarDetailsByUuid).not.toHaveBeenCalled();
    });

    it('shows a placeholder while it fetches a client that is not loaded', async () => {
        const lookups = await mountLookups();

        expect(lookups.clientName('bruno-uuid')).toBe('…');
        await flushPromises();

        expect(getClientDetailsByUuid).toHaveBeenCalledExactlyOnceWith('bruno-uuid');
        expect(lookups.clientName('bruno-uuid')).toBe('Bruno Lima');
    });

    it('shows a placeholder while it fetches a car that is not loaded', async () => {
        const lookups = await mountLookups();

        expect(lookups.carLabel('gol-uuid')).toBe('…');
        await flushPromises();

        expect(getCarDetailsByUuid).toHaveBeenCalledExactlyOnceWith('gol-uuid');
        expect(lookups.carLabel('gol-uuid')).toBe('XYZ9W87 · Volkswagen Gol');
    });

    it('fetches a missing name only once while the list renders it many times', async () => {
        const lookups = await mountLookups();

        lookups.clientName('bruno-uuid');
        lookups.clientName('bruno-uuid');
        lookups.carLabel('gol-uuid');
        lookups.carLabel('gol-uuid');
        await flushPromises();

        expect(getClientDetailsByUuid).toHaveBeenCalledOnce();
        expect(getCarDetailsByUuid).toHaveBeenCalledOnce();
    });

    it('keeps a client and a car sharing a uuid apart', async () => {
        const lookups = await mountLookups();

        lookups.clientName('shared-uuid');
        lookups.carLabel('shared-uuid');
        await flushPromises();

        expect(getClientDetailsByUuid).toHaveBeenCalledWith('shared-uuid');
        expect(getCarDetailsByUuid).toHaveBeenCalledWith('shared-uuid');
    });

    it('keeps the placeholder and does not retry when a name fails to load', async () => {
        const failure = new Error('Network Error');
        getClientDetailsByUuid.mockRejectedValue(failure);
        const lookups = await mountLookups();

        lookups.clientName('ghost-uuid');
        await flushPromises();

        expect(lookups.clientName('ghost-uuid')).toBe('…');
        expect(getClientDetailsByUuid).toHaveBeenCalledOnce();
        expect(logError).toHaveBeenCalledWith(failure);
    });
});
