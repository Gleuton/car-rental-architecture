import { reactive, ref } from 'vue';
import { Modal } from 'bootstrap';
import { createRental } from '@modules/rental/services/rentalApi.js';
import { mapRentalApiError } from '@modules/rental/errors/rentalApiErrorMapper.js';
import { reaisToCents, toApiDateTime } from '@modules/rental/formatters/rentalFormatters.js';

const CREATE_MODAL_ID = 'formCadRental';

function emptyRentalForm() {
    return {
        client_uuid: '',
        car_uuid: '',
        start_date: '',
        end_date: '',
        day_price: '',
    };
}

export function toRentalPayload(form) {
    return {
        client_uuid: form.client_uuid,
        car_uuid: form.car_uuid,
        start_date: toApiDateTime(form.start_date),
        end_date: toApiDateTime(form.end_date),
        day_price_cents: reaisToCents(form.day_price),
    };
}

export function useRentalCreate({ onSuccess } = {}) {
    const createFormPayload = reactive(emptyRentalForm());
    const alertsCreateForm = ref([]);
    const isSubmittingCreateForm = ref(false);
    const runOnSuccess = onSuccess ?? (() => {});

    function resetCreateForm() {
        Object.assign(createFormPayload, emptyRentalForm());
        alertsCreateForm.value = [];
    }

    function closeModal() {
        const modalElement = document.getElementById(CREATE_MODAL_ID);
        if (!modalElement) return;
        Modal.getOrCreateInstance(modalElement).hide();
    }

    async function submitCreateForm() {
        alertsCreateForm.value = [];
        isSubmittingCreateForm.value = true;

        try {
            await createRental(toRentalPayload(createFormPayload));
            resetCreateForm();
            closeModal();
            runOnSuccess();
        } catch (error) {
            alertsCreateForm.value = mapRentalApiError(error);
        } finally {
            isSubmittingCreateForm.value = false;
        }
    }

    return {
        createModalId: CREATE_MODAL_ID,
        createFormPayload,
        submitCreateForm,
        isSubmittingCreateForm,
        resetCreateForm,
        alertsCreateForm,
    };
}
