import { useEntityList } from '@shared/composables/useEntityList.js';
import { listClients } from '@modules/client/services/clientApi.js';

export function useClientList() {
    const { items: clientList, pagination: paginationClient, currentSearch, loadList: loadClientList } = useEntityList(listClients);

    return { clientList, paginationClient, currentSearch, loadClientList };
}
