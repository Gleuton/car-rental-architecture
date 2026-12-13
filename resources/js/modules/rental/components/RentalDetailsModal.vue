<script setup>
import { formatCents, formatDateTime, statusLabel } from '@modules/rental/formatters/rentalFormatters.js';

const emit = defineEmits(['close']);

defineProps({
    detailsRental: {
        type: Object,
        default: null,
    },
    clientName: {
        type: Function,
        required: true,
    },
    carLabel: {
        type: Function,
        required: true,
    },
});
</script>

<template>
    <modal-component title="Detalhes da Locação" modal-id="detailsRental">
        <template #body>
            <dl v-if="detailsRental" class="row mb-0">
                <dt class="col-sm-5">Status</dt>
                <dd class="col-sm-7">{{ statusLabel(detailsRental.status) }}</dd>
                <dt class="col-sm-5">Cliente</dt>
                <dd class="col-sm-7">{{ clientName(detailsRental.clientUuid) }}</dd>
                <dt class="col-sm-5">Carro</dt>
                <dd class="col-sm-7">{{ carLabel(detailsRental.carUuid) }}</dd>
                <dt class="col-sm-5">Período contratado</dt>
                <dd class="col-sm-7">{{ formatDateTime(detailsRental.startDate) }} a {{ formatDateTime(detailsRental.endDate) }}</dd>
                <dt class="col-sm-5">Diária</dt>
                <dd class="col-sm-7">{{ formatCents(detailsRental.dayPriceCents) }}</dd>
                <dt class="col-sm-5">Retirada</dt>
                <dd class="col-sm-7">
                    {{ formatDateTime(detailsRental.pickedUpAt) }}
                    <span v-if="detailsRental.initialKm !== null">· {{ detailsRental.initialKm }} km</span>
                </dd>
                <dt class="col-sm-5">Devolução</dt>
                <dd class="col-sm-7">
                    {{ formatDateTime(detailsRental.returnedAt) }}
                    <span v-if="detailsRental.finalKm !== null">· {{ detailsRental.finalKm }} km</span>
                </dd>
                <dt class="col-sm-5">Total</dt>
                <dd class="col-sm-7 fw-bold">{{ formatCents(detailsRental.totalPriceCents) }}</dd>
            </dl>
        </template>
        <template #footer>
            <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="emit('close')">
                Fechar
            </button>
        </template>
    </modal-component>
</template>
