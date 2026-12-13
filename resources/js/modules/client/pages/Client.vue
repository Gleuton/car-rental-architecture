<script setup>
import TableClients from '@modules/client/components/TableClients.vue';
import ClientCreateModal from '@modules/client/components/ClientCreateModal.vue';
import { useClientList } from '@modules/client/composables/useClientList.js';
import { useClientCreate } from '@modules/client/composables/useClientCreate.js';
import SearchInput from '@shared/components/SearchInput.vue';
import Pagination from '@shared/components/Pagination.vue';

const {
    clientList,
    paginationClient,
    loadClientList,
} = useClientList();

const {
    createModalId,
    createFormPayload,
    submitCreateForm,
    isSubmittingCreateForm,
    resetCreateForm,
    alertsCreateForm,
} = useClientCreate({
    onSuccess: () => loadClientList(),
});
</script>

<template>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <hr>
                <SearchInput :load-list="loadClientList" title="Busca de Clientes" label="Nome ou CPF" />
                <hr>
                <div class="card">
                    <div class="card-header">Clientes</div>

                    <div class="card-body">
                        <TableClients :clients="clientList" />
                    </div>

                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <Pagination :load-list="loadClientList" :pagination="paginationClient" />

                        <ClientCreateModal
                            :modal-id="createModalId"
                            :form-payload="createFormPayload"
                            :submit-form="submitCreateForm"
                            :is-submitting="isSubmittingCreateForm"
                            :reset-form="resetCreateForm"
                            :alerts="alertsCreateForm"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
