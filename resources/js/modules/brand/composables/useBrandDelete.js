import { useEntityDelete } from '@shared/composables/useEntityDelete.js';
import { deleteBrandByUuid, getBrandDetailsByUuid } from '@modules/brand/services/brandApi.js';
import { mapBrandApiError } from '@modules/brand/errors/brandApiErrorMapper.js';

export function useBrandDelete({ onSuccess } = {}) {
    return useEntityDelete({
        fetchDetailsFn: getBrandDetailsByUuid,
        deleteFn: deleteBrandByUuid,
        onSuccess,
        mapError: mapBrandApiError,
    });
}
