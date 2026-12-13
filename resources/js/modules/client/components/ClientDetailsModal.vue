<script setup>
import { formatCpf, formatDate, formatPhone, isDriverLicenseExpired } from '@modules/client/formatters/clientFormatters.js';

const emit = defineEmits(['close']);

defineProps({
    detailsClient: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <modal-component title="Detalhes do Cliente" modal-id="detailsClient">
        <template #body>
            <dl v-if="detailsClient?.uuid" class="row mb-0">
                <dt class="col-sm-4">Nome</dt>
                <dd class="col-sm-8">{{ detailsClient.name }}</dd>
                <dt class="col-sm-4">CPF</dt>
                <dd class="col-sm-8">{{ formatCpf(detailsClient.cpf) }}</dd>
                <dt class="col-sm-4">E-mail</dt>
                <dd class="col-sm-8">{{ detailsClient.email }}</dd>
                <dt class="col-sm-4">Telefone</dt>
                <dd class="col-sm-8">{{ formatPhone(detailsClient.phone) }}</dd>
                <dt class="col-sm-4">CNH</dt>
                <dd class="col-sm-8">{{ detailsClient.driverLicenseNumber }}</dd>
                <dt class="col-sm-4">Validade da CNH</dt>
                <dd class="col-sm-8">
                    {{ formatDate(detailsClient.driverLicenseExpiresAt) }}
                    <span v-if="isDriverLicenseExpired(detailsClient.driverLicenseExpiresAt)" class="badge text-bg-danger ms-1">Vencida</span>
                </dd>
            </dl>
        </template>
        <template #footer>
            <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="emit('close')">
                Fechar
            </button>
        </template>
    </modal-component>
</template>
