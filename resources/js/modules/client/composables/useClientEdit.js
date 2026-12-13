import { reactive, ref } from 'vue';
import { Modal } from 'bootstrap';
import { getClientDetailsByUuid, putClient } from '@modules/client/services/clientApi.js';
import { mapClientApiError } from '@modules/client/errors/clientApiErrorMapper.js';

function emptyEditForm() {
    return {
        uuid: null,
        name: '',
        cpf: '',
        email: '',
        phone: '',
        driver_license_number: '',
        driver_license_expires_at: '',
    };
}

export function useClientEdit({ onSuccess } = {}) {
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

        return getClientDetailsByUuid(uuid)
            .then((response) => {
                const client = response.data.data;
                Object.assign(editInfo, {
                    uuid: client.uuid,
                    name: client.name,
                    cpf: client.cpf,
                    email: client.email,
                    phone: client.phone ?? '',
                    driver_license_number: client.driverLicenseNumber,
                    driver_license_expires_at: client.driverLicenseExpiresAt,
                });
            })
            .catch((error) => {
                console.error(error);
            });
    }

    function submitUpdate() {
        alertsEditForm.value = [];
        const { uuid, ...fields } = editInfo;

        return putClient(uuid, { ...fields, phone: fields.phone || null })
            .then(() => {
                closeModal();
                runOnSuccess();
            })
            .catch((error) => {
                alertsEditForm.value = mapClientApiError(error);
            });
    }

    return {
        editInfo,
        getEditInfo,
        submitUpdate,
        resetEditInfo,
        alertsEditForm,
    };
}
