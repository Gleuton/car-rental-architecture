import { beforeEach, describe, expect, it, vi } from 'vitest';
import { deleteBrandByUuid, getBrandDetailsByUuid, listBrands } from '@modules/brand/services/brandApi.js';
import { useBrandList } from '@modules/brand/composables/useBrandList.js';
import { useBrandDelete } from '@modules/brand/composables/useBrandDelete.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { flushPromises } from '../../../support/flushPromises.js';
import { detailsResponse, domainConflict } from '../../../support/apiResponses.js';

vi.mock('@modules/brand/services/brandApi.js', () => ({
    listBrands: vi.fn(),
    getBrandDetailsByUuid: vi.fn(),
    deleteBrandByUuid: vi.fn(),
}));

beforeEach(() => {
    listBrands.mockResolvedValue({ data: { data: [{ uuid: 'brand-uuid' }], meta: { current_page: 1 } } });
});

describe('useBrandList', () => {
    it('lists the brands through the brand api', async () => {
        const { composable } = mountComposable(() => useBrandList());
        await flushPromises();

        await composable.loadBrandList(2, 'fi');

        expect(listBrands).toHaveBeenLastCalledWith({ page: 2, search: 'fi' });
        expect(composable.brandList.value).toEqual([{ uuid: 'brand-uuid' }]);
        expect(composable.paginationBrand.value).toEqual({ current_page: 1 });
    });
});

describe('useBrandDelete', () => {
    it('confirms the deletion with the brand name', async () => {
        getBrandDetailsByUuid.mockResolvedValue(detailsResponse({ uuid: 'brand-uuid', name: 'Fiat' }));
        const { deleteInfo, getDeleteInfo } = useBrandDelete();

        await getDeleteInfo('brand-uuid');

        expect(deleteInfo).toEqual({ uuid: 'brand-uuid', name: 'Fiat' });
    });

    it('deletes through the brand api and translates its errors', async () => {
        deleteBrandByUuid.mockRejectedValue(domainConflict('brand', 'HAS_MODELS'));
        const { alertsDelete, deleteSubmit } = useBrandDelete();

        await deleteSubmit('brand-uuid');

        expect(deleteBrandByUuid).toHaveBeenCalledWith('brand-uuid');
        expect(alertsDelete.value).toEqual(['A marca tem modelos cadastrados e não pode ser excluída.']);
    });

    it('notifies the page after deleting', async () => {
        const onSuccess = vi.fn();
        deleteBrandByUuid.mockResolvedValue({});
        const { deleteSubmit } = useBrandDelete({ onSuccess });

        await deleteSubmit('brand-uuid');

        expect(onSuccess).toHaveBeenCalledOnce();
    });
});
