import { beforeEach, describe, expect, it, vi } from 'vitest';
import { deleteCarByUuid, getCarDetailsByUuid, listCars } from '@modules/car/services/carApi.js';
import { useCarList } from '@modules/car/composables/useCarList.js';
import { useCarDelete } from '@modules/car/composables/useCarDelete.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { flushPromises } from '../../../support/flushPromises.js';
import { detailsResponse, domainConflict } from '../../../support/apiResponses.js';

vi.mock('@modules/car/services/carApi.js', () => ({
    listCars: vi.fn(),
    getCarDetailsByUuid: vi.fn(),
    deleteCarByUuid: vi.fn(),
}));

beforeEach(() => {
    listCars.mockResolvedValue({ data: { data: [{ uuid: 'car-uuid' }], meta: { current_page: 1 } } });
});

describe('useCarList', () => {
    it('lists the cars through the car api', async () => {
        const { composable } = mountComposable(() => useCarList());
        await flushPromises();

        await composable.loadCarList(2, 'ABC');

        expect(listCars).toHaveBeenLastCalledWith({ page: 2, search: 'ABC' });
        expect(composable.carList.value).toEqual([{ uuid: 'car-uuid' }]);
        expect(composable.paginationCar.value).toEqual({ current_page: 1 });
        expect(composable.currentSearch.value).toBe('ABC');
    });
});

describe('useCarDelete', () => {
    it('confirms the deletion with the license plate', async () => {
        getCarDetailsByUuid.mockResolvedValue(detailsResponse({ uuid: 'car-uuid', licensePlate: 'ABC1D23' }));
        const { deleteInfo, getDeleteInfo } = useCarDelete();

        await getDeleteInfo('car-uuid');

        expect(deleteInfo).toEqual({ uuid: 'car-uuid', name: 'ABC1D23' });
    });

    it('deletes through the car api and translates its errors', async () => {
        deleteCarByUuid.mockRejectedValue(domainConflict('car', 'HAS_RENTALS'));
        const { alertsDelete, deleteSubmit } = useCarDelete();

        await deleteSubmit('car-uuid');

        expect(deleteCarByUuid).toHaveBeenCalledWith('car-uuid');
        expect(alertsDelete.value).toEqual(['O carro tem locações e não pode ser excluído.']);
    });

    it('notifies the page after deleting', async () => {
        const onSuccess = vi.fn();
        deleteCarByUuid.mockResolvedValue({});
        const { deleteSubmit } = useCarDelete({ onSuccess });

        await deleteSubmit('car-uuid');

        expect(onSuccess).toHaveBeenCalledOnce();
    });
});
