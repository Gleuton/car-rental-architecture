<script setup>
import TableClients from '@modules/client/components/TableClients.vue';
import { useClientList } from '@modules/client/composables/useClientList.js';
import SearchInput from '@shared/components/SearchInput.vue';
import Pagination from '@shared/components/Pagination.vue';

const {
    clientList,
    paginationClient,
    loadClientList,
} = useClientList();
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
