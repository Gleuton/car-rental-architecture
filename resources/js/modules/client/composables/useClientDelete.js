import { useEntityDelete } from '@shared/composables/useEntityDelete.js';
import { deleteClientByUuid, getClientDetailsByUuid } from '@modules/client/services/clientApi.js';

export function useClientDelete({ onSuccess } = {}) {
    return useEntityDelete({
        fetchDetailsFn: getClientDetailsByUuid,
        deleteFn: deleteClientByUuid,
        onSuccess,
    });
}
