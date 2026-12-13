<script setup>
import TableClients from '@modules/client/components/TableClients.vue';
import ClientCreateModal from '@modules/client/components/ClientCreateModal.vue';
import ClientDetailsModal from '@modules/client/components/ClientDetailsModal.vue';
import ClientEditModal from '@modules/client/components/ClientEditModal.vue';
import { useClientList } from '@modules/client/composables/useClientList.js';
import { useClientCreate } from '@modules/client/composables/useClientCreate.js';
import { useClientDetails } from '@modules/client/composables/useClientDetails.js';
import { useClientEdit } from '@modules/client/composables/useClientEdit.js';
import { useClientDelete } from '@modules/client/composables/useClientDelete.js';
import DeleteModal from '@shared/components/DeleteModal.vue';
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

const {
    detailsClient,
    getDetailsInfo,
    resetDetailsInfo,
} = useClientDetails();

const {
    editInfo,
    getEditInfo,
    submitUpdate,
    resetEditInfo,
    alertsEditForm,
} = useClientEdit({
    onSuccess: () => loadClientList(),
});

const {
    deleteInfo,
    alertsDelete,
    getDeleteInfo,
    deleteSubmit,
    resetDeleteInfo,
} = useClientDelete({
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
                        <TableClients
                            :clients="clientList"
                            @details="getDetailsInfo"
                            @edit="getEditInfo"
                            @delete="getDeleteInfo"
                        />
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

    <ClientDetailsModal
        :details-client="detailsClient"
        @close="resetDetailsInfo"
    />
    <ClientEditModal
        :edit-info="editInfo"
        :alerts="alertsEditForm"
        @confirm="submitUpdate"
        @close="resetEditInfo"
    />
    <DeleteModal
        :delete-info="deleteInfo"
        :alerts="alertsDelete"
        title="Excluir Cliente"
        entity-label="o cliente"
        modal-id="deleteClient"
        @confirm="deleteSubmit"
        @close="resetDeleteInfo"
    />
</template>
