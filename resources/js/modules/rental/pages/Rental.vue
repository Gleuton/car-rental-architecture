<script setup>
import RentalCreateModal from '@modules/rental/components/RentalCreateModal.vue';
import RentalFilters from '@modules/rental/components/RentalFilters.vue';
import TableRentals from '@modules/rental/components/TableRentals.vue';
import { useRentalCreate } from '@modules/rental/composables/useRentalCreate.js';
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
                        />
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
</template>
