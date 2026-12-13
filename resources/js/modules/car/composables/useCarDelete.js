import { useEntityDelete } from '@shared/composables/useEntityDelete.js';
import { deleteCarByUuid, getCarDetailsByUuid } from '@modules/car/services/carApi.js';
import { mapCarApiError } from '@modules/car/errors/carApiErrorMapper.js';

export function useCarDelete({ onSuccess } = {}) {
    return useEntityDelete({
        fetchDetailsFn: getCarDetailsByUuid,
        deleteFn: deleteCarByUuid,
        onSuccess,
        nameOf: (car) => car.licensePlate,
        mapError: mapCarApiError,
    });
}
