import { useEntityDelete } from '@shared/composables/useEntityDelete.js';
import { deleteModelCarByUuid, getModelCarDetailsByUuid } from '@modules/car-models/services/carModelApi.js';
import { mapCarModelApiError } from '@modules/car-models/errors/carModelApiErrorMapper.js';

export function useCarModelDelete({ onSuccess } = {}) {
    return useEntityDelete({
        fetchDetailsFn: getModelCarDetailsByUuid,
        deleteFn: deleteModelCarByUuid,
        onSuccess,
        mapError: mapCarModelApiError,
    });
}
