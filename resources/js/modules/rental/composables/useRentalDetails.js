import { ref } from 'vue';
import { getRentalDetailsByUuid } from '@modules/rental/services/rentalApi.js';

export function useRentalDetails() {
    const detailsRental = ref(null);

    function resetDetailsInfo() {
        detailsRental.value = null;
    }

    function getDetailsInfo(uuid) {
        resetDetailsInfo();

        return getRentalDetailsByUuid(uuid)
            .then((response) => {
                detailsRental.value = response.data.data;
            })
            .catch((error) => {
                console.error(error);
            });
    }

    return { detailsRental, getDetailsInfo, resetDetailsInfo };
}
