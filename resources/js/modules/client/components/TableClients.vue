<script setup>
import { formatCpf, formatDate, formatPhone, isDriverLicenseExpired } from '@modules/client/formatters/clientFormatters.js';

const emit = defineEmits(['details', 'edit', 'delete']);

defineProps({
    clients: {
        type: Array,
        required: true,
        default: () => [],
    },
});
</script>

<template>
    <table class="table table-bordered table-hover">
        <thead class="table-dark text-center">
        <tr>
            <th>Nome</th>
            <th>CPF</th>
            <th>Telefone</th>
            <th>Validade da CNH</th>
            <th>Ações</th>
        </tr>
        </thead>
        <tbody>
        <tr v-for="client in clients" :key="client.uuid">
            <td>{{ client.name }}</td>
            <td>{{ formatCpf(client.cpf) }}</td>
            <td>{{ formatPhone(client.phone) }}</td>
            <td>
                {{ formatDate(client.driverLicenseExpiresAt) }}
                <span v-if="isDriverLicenseExpired(client.driverLicenseExpiresAt)" class="badge text-bg-danger ms-1">Vencida</span>
            </td>
            <td class="text-center">
                <div class="btn-group" role="group" aria-label="Ações do cliente">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-toggle="modal"
                        data-bs-target="#detailsClient"
                        @click="emit('details', client.uuid)"
                    >Detalhes</button>
                    <button
                        type="button"
                        class="btn btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#editClient"
                        @click="emit('edit', client.uuid)"
                    >Editar</button>
                    <button
                        type="button"
                        class="btn btn-danger"
                        data-bs-toggle="modal"
                        data-bs-target="#deleteClient"
                        @click="emit('delete', client.uuid)"
                    >Excluir</button>
                </div>
            </td>
        </tr>
        </tbody>
    </table>
</template>
