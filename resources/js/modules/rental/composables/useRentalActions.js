import { reactive, ref } from 'vue';
import { Modal } from 'bootstrap';
import {
    cancelRental,
    deleteRentalByUuid,
    pickUpRental,
    returnRental,
} from '@modules/rental/services/rentalApi.js';
import { mapRentalApiError } from '@modules/rental/errors/rentalApiErrorMapper.js';

export const RENTAL_ACTION_MODAL_ID = 'rentalAction';

export const RENTAL_ACTIONS = {
    pickUp: {
        title: 'Retirar carro',
        question: 'Confirmar a retirada do carro? O km atual do carro será registrado como km inicial.',
        confirmLabel: 'Retirar',
        buttonClass: 'btn-success',
        run: (pendingAction) => pickUpRental(pendingAction.uuid),
    },
    returnCar: {
        title: 'Devolver carro',
        question: 'Informe o km do carro na devolução.',
        confirmLabel: 'Devolver',
        buttonClass: 'btn-success',
        run: (pendingAction) => returnRental(pendingAction.uuid, Number(pendingAction.finalKm)),
    },
    cancel: {
        title: 'Cancelar reserva',
        question: 'Confirmar o cancelamento da reserva? O carro fica livre para o período.',
        confirmLabel: 'Cancelar reserva',
        buttonClass: 'btn-warning',
        run: (pendingAction) => cancelRental(pendingAction.uuid),
    },
    remove: {
        title: 'Excluir locação',
        question: 'Confirmar a exclusão da locação? Essa ação não pode ser desfeita.',
        confirmLabel: 'Excluir',
        buttonClass: 'btn-danger',
        run: (pendingAction) => deleteRentalByUuid(pendingAction.uuid),
    },
};

function emptyPendingAction() {
    return {
        type: '',
        uuid: null,
        initialKm: null,
        finalKm: '',
    };
}

export function useRentalActions({ onSuccess } = {}) {
    const runOnSuccess = onSuccess ?? (() => {});
    const pendingAction = reactive(emptyPendingAction());
    const alertsAction = ref([]);
    const isRunningAction = ref(false);

    function resetAction() {
        Object.assign(pendingAction, emptyPendingAction());
        alertsAction.value = [];
    }

    function prepareAction(type, rental) {
        resetAction();
        Object.assign(pendingAction, {
            type,
            uuid: rental.uuid,
            initialKm: rental.initialKm,
            finalKm: rental.initialKm ?? '',
        });
    }

    function closeModal() {
        const modalElement = document.getElementById(RENTAL_ACTION_MODAL_ID);
        if (!modalElement) return;
        Modal.getOrCreateInstance(modalElement).hide();
    }

    async function confirmAction() {
        alertsAction.value = [];
        isRunningAction.value = true;

        try {
            await RENTAL_ACTIONS[pendingAction.type].run(pendingAction);
            closeModal();
            resetAction();
            runOnSuccess();
        } catch (error) {
            alertsAction.value = mapRentalApiError(error);
        } finally {
            isRunningAction.value = false;
        }
    }

    return { pendingAction, alertsAction, isRunningAction, prepareAction, confirmAction, resetAction };
}
