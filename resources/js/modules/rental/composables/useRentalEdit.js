import { reactive, ref } from 'vue';
import { Modal } from 'bootstrap';
import { getRentalDetailsByUuid, putRental } from '@modules/rental/services/rentalApi.js';
import { mapRentalApiError } from '@modules/rental/errors/rentalApiErrorMapper.js';
import { centsToReais, toLocalDateTime } from '@modules/rental/formatters/rentalFormatters.js';
import { toRentalPayload } from '@modules/rental/composables/useRentalCreate.js';

function emptyEditForm() {
    return {
        uuid: null,
        client_uuid: '',
        car_uuid: '',
        start_date: '',
        end_date: '',
        day_price: '',
    };
}

export function useRentalEdit({ onSuccess } = {}) {
    const runOnSuccess = onSuccess ?? (() => {});
    const editInfo = reactive(emptyEditForm());
    const alertsEditForm = ref([]);

    function resetEditInfo() {
        Object.assign(editInfo, emptyEditForm());
        alertsEditForm.value = [];
    }

    function closeModal() {
        const modal = document.querySelector('.modal.show');
        Modal.getInstance(modal)?.hide();
        resetEditInfo();
    }

    function getEditInfo(uuid) {
        resetEditInfo();

        return getRentalDetailsByUuid(uuid)
            .then((response) => {
                const rental = response.data.data;
                Object.assign(editInfo, {
                    uuid: rental.uuid,
                    client_uuid: rental.clientUuid,
                    car_uuid: rental.carUuid,
                    start_date: toLocalDateTime(rental.startDate),
                    end_date: toLocalDateTime(rental.endDate),
                    day_price: centsToReais(rental.dayPriceCents),
                });
            })
            .catch((error) => {
                console.error(error);
            });
    }

    function submitUpdate() {
        alertsEditForm.value = [];

        return putRental(editInfo.uuid, toRentalPayload(editInfo))
            .then(() => {
                closeModal();
                runOnSuccess();
            })
            .catch((error) => {
                alertsEditForm.value = mapRentalApiError(error);
            });
    }

    return { editInfo, getEditInfo, submitUpdate, resetEditInfo, alertsEditForm };
}
