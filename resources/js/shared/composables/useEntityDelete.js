import { reactive, ref } from 'vue';
import { Modal } from 'bootstrap';
import { mapApiError } from '@shared/errors/apiErrorMapper.js';

const nameField = (entity) => entity.name;

export function useEntityDelete({ fetchDetailsFn, deleteFn, onSuccess, nameOf = nameField, mapError = mapApiError } = {}) {
    const runOnSuccess = onSuccess ?? (() => {});
    const alertsDelete = ref([]);
    const deleteInfo = reactive({
        uuid: null,
        name: '',
    });

    function resetDeleteInfo() {
        deleteInfo.uuid = null;
        deleteInfo.name = '';
        alertsDelete.value = [];
    }

    function closeModal() {
        const modal = document.querySelector('.modal.show');
        Modal.getInstance(modal)?.hide();
    }

    function getDeleteInfo(uuid) {
        resetDeleteInfo();

        return fetchDetailsFn(uuid)
            .then((response) => {
                deleteInfo.uuid = response.data.data.uuid;
                deleteInfo.name = nameOf(response.data.data);
            })
            .catch((error) => {
                console.error(error);
            });
    }

    function deleteSubmit(uuid) {
        alertsDelete.value = [];

        return deleteFn(uuid)
            .then(() => {
                runOnSuccess();
                closeModal();
                resetDeleteInfo();
            })
            .catch((error) => {
                alertsDelete.value = mapError(error);
            });
    }

    return { deleteInfo, alertsDelete, getDeleteInfo, deleteSubmit, resetDeleteInfo };
}
