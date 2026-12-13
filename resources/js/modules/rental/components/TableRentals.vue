<script setup>
import { formatCents, formatDateTime, statusBadge, statusLabel } from '@modules/rental/formatters/rentalFormatters.js';

defineProps({
    rentals: {
        type: Array,
        required: true,
        default: () => [],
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
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-dark text-center">
        <tr>
            <th>Cliente</th>
            <th>Carro</th>
            <th>Início</th>
            <th>Término</th>
            <th>Diária</th>
            <th>Total</th>
            <th>Status</th>
            <th>Ações</th>
        </tr>
        </thead>
        <tbody>
        <tr v-for="rental in rentals" :key="rental.uuid">
            <td>{{ clientName(rental.clientUuid) }}</td>
            <td>{{ carLabel(rental.carUuid) }}</td>
            <td>{{ formatDateTime(rental.startDate) }}</td>
            <td>{{ formatDateTime(rental.endDate) }}</td>
            <td class="text-end">{{ formatCents(rental.dayPriceCents) }}</td>
            <td class="text-end">{{ formatCents(rental.totalPriceCents) }}</td>
            <td class="text-center"><span class="badge" :class="statusBadge(rental.status)">{{ statusLabel(rental.status) }}</span></td>
            <td class="text-center">
                <slot name="actions" :rental="rental"></slot>
            </td>
        </tr>
        </tbody>
    </table>
</template>
