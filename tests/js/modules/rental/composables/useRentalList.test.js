import { beforeEach, describe, expect, it, vi } from 'vitest';
import { listRentals } from '@modules/rental/services/rentalApi.js';
import { useRentalList } from '@modules/rental/composables/useRentalList.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { flushPromises } from '../../../support/flushPromises.js';

vi.mock('@modules/rental/services/rentalApi.js', () => ({ listRentals: vi.fn() }));

const emptyFilters = { client_uuid: '', car_uuid: '', status: '', start_date_from: '', start_date_to: '' };

async function mountRentalList() {
    const { composable } = mountComposable(() => useRentalList());
    await flushPromises();

    return composable;
}

beforeEach(() => {
    listRentals.mockResolvedValue({ data: { data: [{ uuid: 'rental-uuid' }], meta: { current_page: 1 } } });
});

describe('useRentalList', () => {
    it('lists the first page without filters as soon as it is mounted', async () => {
        const rentalList = await mountRentalList();

        expect(listRentals).toHaveBeenCalledExactlyOnceWith({ page: 1 });
        expect(rentalList.rentalFilters).toEqual(emptyFilters);
        expect(rentalList.rentalList.value).toEqual([{ uuid: 'rental-uuid' }]);
        expect(rentalList.paginationRental.value).toEqual({ current_page: 1 });
    });

    it('sends the chosen filters with the requested page', async () => {
        const rentalList = await mountRentalList();
        Object.assign(rentalList.rentalFilters, { client_uuid: 'client-uuid', car_uuid: 'car-uuid', status: 'active' });

        await rentalList.loadRentalList(3);

        expect(listRentals).toHaveBeenLastCalledWith({ page: 3, client_uuid: 'client-uuid', car_uuid: 'car-uuid', status: 'active' });
    });

    it('covers the whole days of the start date range', async () => {
        const rentalList = await mountRentalList();
        Object.assign(rentalList.rentalFilters, { start_date_from: '2026-12-01', start_date_to: '2026-12-31' });

        await rentalList.loadRentalList();

        expect(listRentals).toHaveBeenLastCalledWith({
            page: 1,
            start_date_from: '2026-12-01 00:00:00',
            start_date_to: '2026-12-31 23:59:59',
        });
    });

    it('accepts a start date range open on one side', async () => {
        const rentalList = await mountRentalList();
        rentalList.rentalFilters.start_date_to = '2026-12-31';

        await rentalList.loadRentalList();

        expect(listRentals).toHaveBeenLastCalledWith({ page: 1, start_date_to: '2026-12-31 23:59:59' });
    });

    it('clears the filters and lists the first page again', async () => {
        const rentalList = await mountRentalList();
        Object.assign(rentalList.rentalFilters, { status: 'returned', start_date_from: '2026-12-01' });
        await rentalList.loadRentalList(2);

        await rentalList.clearRentalFilters();

        expect(rentalList.rentalFilters).toEqual(emptyFilters);
        expect(listRentals).toHaveBeenLastCalledWith({ page: 1 });
    });
});
