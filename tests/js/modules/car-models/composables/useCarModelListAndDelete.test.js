import { beforeEach, describe, expect, it, vi } from 'vitest';
import { deleteModelCarByUuid, getModelCarDetailsByUuid, listModelCar } from '@modules/car-models/services/carModelApi.js';
import { useModelList } from '@modules/car-models/composables/useModelList.js';
import { useCarModelDelete } from '@modules/car-models/composables/useCarModelDelete.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { flushPromises } from '../../../support/flushPromises.js';
import { detailsResponse, domainConflict } from '../../../support/apiResponses.js';

vi.mock('@modules/car-models/services/carModelApi.js', () => ({
    listModelCar: vi.fn(),
    getModelCarDetailsByUuid: vi.fn(),
    deleteModelCarByUuid: vi.fn(),
}));

beforeEach(() => {
    listModelCar.mockResolvedValue({ data: { data: [{ uuid: 'model-uuid' }], meta: { current_page: 1 } } });
});

describe('useModelList', () => {
    it('lists the car models of a brand through the car model api', async () => {
        const { composable } = mountComposable(() => useModelList());
        await flushPromises();

        await composable.loadModelList(2, 'uno', 'brand-uuid');

        expect(listModelCar).toHaveBeenLastCalledWith({ page: 2, search: 'uno', brandUuid: 'brand-uuid' });
        expect(composable.modelList.value).toEqual([{ uuid: 'model-uuid' }]);
        expect(composable.paginationModel.value).toEqual({ current_page: 1 });
        expect(composable.currentSearch.value).toBe('uno');
    });

    it('lists the first page of every brand by default', async () => {
        const { composable } = mountComposable(() => useModelList());
        await flushPromises();

        await composable.loadModelList();

        expect(listModelCar).toHaveBeenLastCalledWith({ page: 1, search: '', brandUuid: '' });
    });
});

describe('useCarModelDelete', () => {
    it('confirms the deletion with the car model name', async () => {
        getModelCarDetailsByUuid.mockResolvedValue(detailsResponse({ uuid: 'model-uuid', name: 'Uno' }));
        const { deleteInfo, getDeleteInfo } = useCarModelDelete();

        await getDeleteInfo('model-uuid');

        expect(deleteInfo).toEqual({ uuid: 'model-uuid', name: 'Uno' });
    });

    it('deletes through the car model api and translates its errors', async () => {
        deleteModelCarByUuid.mockRejectedValue(domainConflict('car_model', 'HAS_CARS'));
        const { alertsDelete, deleteSubmit } = useCarModelDelete();

        await deleteSubmit('model-uuid');

        expect(deleteModelCarByUuid).toHaveBeenCalledWith('model-uuid');
        expect(alertsDelete.value).toEqual(['O modelo tem carros cadastrados e não pode ser excluído.']);
    });

    it('notifies the page after deleting', async () => {
        const onSuccess = vi.fn();
        deleteModelCarByUuid.mockResolvedValue({});
        const { deleteSubmit } = useCarModelDelete({ onSuccess });

        await deleteSubmit('model-uuid');

        expect(onSuccess).toHaveBeenCalledOnce();
    });
});
