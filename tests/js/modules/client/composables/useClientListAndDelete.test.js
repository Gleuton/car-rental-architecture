import { beforeEach, describe, expect, it, vi } from 'vitest';
import { deleteClientByUuid, getClientDetailsByUuid, listClients } from '@modules/client/services/clientApi.js';
import { useClientList } from '@modules/client/composables/useClientList.js';
import { useClientDelete } from '@modules/client/composables/useClientDelete.js';
import { mountComposable } from '../../../support/mountComposable.js';
import { flushPromises } from '../../../support/flushPromises.js';
import { detailsResponse, domainConflict } from '../../../support/apiResponses.js';

vi.mock('@modules/client/services/clientApi.js', () => ({
    listClients: vi.fn(),
    getClientDetailsByUuid: vi.fn(),
    deleteClientByUuid: vi.fn(),
}));

beforeEach(() => {
    listClients.mockResolvedValue({ data: { data: [{ uuid: 'client-uuid' }], meta: { current_page: 1 } } });
});

describe('useClientList', () => {
    it('lists the clients through the client api', async () => {
        const { composable } = mountComposable(() => useClientList());
        await flushPromises();

        await composable.loadClientList(2, 'ana');

        expect(listClients).toHaveBeenLastCalledWith({ page: 2, search: 'ana' });
        expect(composable.clientList.value).toEqual([{ uuid: 'client-uuid' }]);
        expect(composable.paginationClient.value).toEqual({ current_page: 1 });
        expect(composable.currentSearch.value).toBe('ana');
    });
});

describe('useClientDelete', () => {
    it('confirms the deletion with the client name', async () => {
        getClientDetailsByUuid.mockResolvedValue(detailsResponse({ uuid: 'client-uuid', name: 'Ana Souza' }));
        const { deleteInfo, getDeleteInfo } = useClientDelete();

        await getDeleteInfo('client-uuid');

        expect(deleteInfo).toEqual({ uuid: 'client-uuid', name: 'Ana Souza' });
    });

    it('deletes through the client api and translates its errors', async () => {
        deleteClientByUuid.mockRejectedValue(domainConflict('client', 'HAS_RENTALS'));
        const { alertsDelete, deleteSubmit } = useClientDelete();

        await deleteSubmit('client-uuid');

        expect(deleteClientByUuid).toHaveBeenCalledWith('client-uuid');
        expect(alertsDelete.value).toEqual(['O cliente tem locações e não pode ser excluído.']);
    });

    it('notifies the page after deleting', async () => {
        const onSuccess = vi.fn();
        deleteClientByUuid.mockResolvedValue({});
        const { deleteSubmit } = useClientDelete({ onSuccess });

        await deleteSubmit('client-uuid');

        expect(onSuccess).toHaveBeenCalledOnce();
    });
});
