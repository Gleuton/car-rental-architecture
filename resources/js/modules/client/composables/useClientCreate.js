import { reactive, ref } from 'vue';
import { Modal } from 'bootstrap';
import { createClient } from '@modules/client/services/clientApi.js';
import { mapClientApiError } from '@modules/client/errors/clientApiErrorMapper.js';

const CREATE_MODAL_ID = 'formCadClient';

function emptyClientForm() {
    return {
        name: '',
        cpf: '',
        email: '',
        phone: '',
        driver_license_number: '',
        driver_license_expires_at: '',
    };
}

export function useClientCreate({ onSuccess } = {}) {
    const createFormPayload = reactive(emptyClientForm());
    const alertsCreateForm = ref([]);
    const isSubmittingCreateForm = ref(false);
    const runOnSuccess = onSuccess ?? (() => {});

    function resetCreateForm() {
        Object.assign(createFormPayload, emptyClientForm());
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
            await createClient({
                ...createFormPayload,
                phone: createFormPayload.phone || null,
            });
            resetCreateForm();
            closeModal();
            runOnSuccess();
        } catch (error) {
            alertsCreateForm.value = mapClientApiError(error);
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
