import { reactive } from 'vue';
import { getClientDetailsByUuid } from '@modules/client/services/clientApi.js';

function emptyClientDetails() {
    return {
        uuid: null,
        name: '',
        cpf: '',
        email: '',
        phone: null,
        driverLicenseNumber: '',
        driverLicenseExpiresAt: '',
    };
}

export function useClientDetails() {
    const detailsClient = reactive(emptyClientDetails());

    function resetDetailsInfo() {
        Object.assign(detailsClient, emptyClientDetails());
    }

    function getDetailsInfo(uuid) {
        resetDetailsInfo();

        return getClientDetailsByUuid(uuid)
            .then((response) => {
                Object.assign(detailsClient, response.data.data);
            })
            .catch((error) => {
                console.error(error);
            });
    }

    return {
        detailsClient,
        getDetailsInfo,
        resetDetailsInfo,
    };
}
