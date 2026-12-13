<script setup>
import RentalActionModal from '@modules/rental/components/RentalActionModal.vue';
import RentalCreateModal from '@modules/rental/components/RentalCreateModal.vue';
import RentalDetailsModal from '@modules/rental/components/RentalDetailsModal.vue';
import RentalEditModal from '@modules/rental/components/RentalEditModal.vue';
import RentalFilters from '@modules/rental/components/RentalFilters.vue';
import TableRentals from '@modules/rental/components/TableRentals.vue';
import { RENTAL_ACTION_MODAL_ID, useRentalActions } from '@modules/rental/composables/useRentalActions.js';
import { useRentalCreate } from '@modules/rental/composables/useRentalCreate.js';
import { useRentalDetails } from '@modules/rental/composables/useRentalDetails.js';
import { useRentalEdit } from '@modules/rental/composables/useRentalEdit.js';
import { useRentalList } from '@modules/rental/composables/useRentalList.js';
import { useRentalLookups } from '@modules/rental/composables/useRentalLookups.js';
import Pagination from '@shared/components/Pagination.vue';

const {
    rentalList,
    paginationRental,
    rentalFilters,
    loadRentalList,
    clearRentalFilters,
} = useRentalList();

const {
    clients,
    cars,
    clientName,
    carLabel,
    carLabelOf,
} = useRentalLookups();

const {
    createModalId,
    createFormPayload,
    submitCreateForm,
    isSubmittingCreateForm,
    resetCreateForm,
    alertsCreateForm,
} = useRentalCreate({
    onSuccess: () => loadRentalList(),
});

const {
    detailsRental,
    getDetailsInfo,
    resetDetailsInfo,
} = useRentalDetails();

const {
    editInfo,
    getEditInfo,
    submitUpdate,
    resetEditInfo,
    alertsEditForm,
} = useRentalEdit({
    onSuccess: () => loadRentalList(),
});

const {
    pendingAction,
    alertsAction,
    isRunningAction,
    prepareAction,
    confirmAction,
    resetAction,
} = useRentalActions({
    onSuccess: () => loadRentalList(),
});

const ACTIONS_BY_STATUS = {
    reserved: [
        { type: 'pickUp', label: 'Retirar', buttonClass: 'btn-success' },
        { type: 'cancel', label: 'Cancelar', buttonClass: 'btn-warning' },
        { type: 'remove', label: 'Excluir', buttonClass: 'btn-danger' },
    ],
    active: [
        { type: 'returnCar', label: 'Devolver', buttonClass: 'btn-success' },
    ],
    returned: [
        { type: 'remove', label: 'Excluir', buttonClass: 'btn-danger' },
    ],
    canceled: [
        { type: 'remove', label: 'Excluir', buttonClass: 'btn-danger' },
    ],
};
</script>

<template>
    <div class="container-fluid px-4">
        <div class="row justify-content-center">
            <div class="col-xl-11">
                <hr>
                <RentalFilters
                    :filters="rentalFilters"
                    :clients="clients"
                    :cars="cars"
                    :car-label-of="carLabelOf"
                    @search="loadRentalList()"
                    @clear="clearRentalFilters"
                />
                <hr>
                <div class="card">
                    <div class="card-header">Locações</div>

                    <div class="card-body table-responsive">
                        <TableRentals
                            :rentals="rentalList"
                            :client-name="clientName"
                            :car-label="carLabel"
                        >
                            <template #actions="{ rental }">
                                <div class="btn-group btn-group-sm" role="group" aria-label="Ações da locação">
                                    <button
                                        type="button"
                                        class="btn btn-secondary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailsRental"
                                        @click="getDetailsInfo(rental.uuid)"
                                    >Detalhes</button>
                                    <button
                                        v-if="rental.status === 'reserved'"
                                        type="button"
                                        class="btn btn-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editRental"
                                        @click="getEditInfo(rental.uuid)"
                                    >Editar</button>
                                    <button
                                        v-for="action in ACTIONS_BY_STATUS[rental.status] ?? []"
                                        :key="action.type"
                                        type="button"
                                        class="btn"
                                        :class="action.buttonClass"
                                        data-bs-toggle="modal"
                                        :data-bs-target="`#${RENTAL_ACTION_MODAL_ID}`"
                                        @click="prepareAction(action.type, rental)"
                                    >{{ action.label }}</button>
                                </div>
                            </template>
                        </TableRentals>
                    </div>

                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <Pagination :load-list="loadRentalList" :pagination="paginationRental" />

                        <RentalCreateModal
                            :modal-id="createModalId"
                            :form-payload="createFormPayload"
                            :submit-form="submitCreateForm"
                            :is-submitting="isSubmittingCreateForm"
                            :reset-form="resetCreateForm"
                            :alerts="alertsCreateForm"
                            :clients="clients"
                            :cars="cars"
                            :car-label-of="carLabelOf"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>

    <RentalDetailsModal
        :details-rental="detailsRental"
        :client-name="clientName"
        :car-label="carLabel"
        @close="resetDetailsInfo"
    />
    <RentalEditModal
        :edit-info="editInfo"
        :alerts="alertsEditForm"
        :clients="clients"
        :cars="cars"
        :car-label-of="carLabelOf"
        @confirm="submitUpdate"
        @close="resetEditInfo"
    />
    <RentalActionModal
        :pending-action="pendingAction"
        :alerts="alertsAction"
        :is-running="isRunningAction"
        @confirm="confirmAction"
        @close="resetAction"
    />
</template>
