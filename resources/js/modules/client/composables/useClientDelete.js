import { useEntityDelete } from '@shared/composables/useEntityDelete.js';
import { deleteClientByUuid, getClientDetailsByUuid } from '@modules/client/services/clientApi.js';
import { mapClientApiError } from '@modules/client/errors/clientApiErrorMapper.js';

export function useClientDelete({ onSuccess } = {}) {
    return useEntityDelete({
        fetchDetailsFn: getClientDetailsByUuid,
        deleteFn: deleteClientByUuid,
        onSuccess,
        mapError: mapClientApiError,
    });
}
