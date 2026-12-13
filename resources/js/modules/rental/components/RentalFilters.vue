<script setup>
import { RENTAL_STATUSES } from '@modules/rental/formatters/rentalFormatters.js';

const emit = defineEmits(['search', 'clear']);

defineProps({
    filters: {
        type: Object,
        required: true,
    },
    clients: {
        type: Array,
        default: () => [],
    },
    cars: {
        type: Array,
        default: () => [],
    },
    carLabelOf: {
        type: Function,
        required: true,
    },
});
</script>

<template>
    <div class="card mb-3">
        <div class="card-header">Busca de Locações</div>
        <div class="card-body">
            <form class="row g-3" @submit.prevent="emit('search')">
                <div class="col-md-4">
                    <label for="filter_client" class="form-label">Cliente</label>
                    <select id="filter_client" v-model="filters.client_uuid" class="form-select">
                        <option value="">Todos</option>
                        <option v-for="client in clients" :key="client.uuid" :value="client.uuid">{{ client.name }}</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_car" class="form-label">Carro</label>
                    <select id="filter_car" v-model="filters.car_uuid" class="form-select">
                        <option value="">Todos</option>
                        <option v-for="car in cars" :key="car.uuid" :value="car.uuid">{{ carLabelOf(car) }}</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_status" class="form-label">Status</label>
                    <select id="filter_status" v-model="filters.status" class="form-select">
                        <option value="">Todos</option>
                        <option v-for="(status, value) in RENTAL_STATUSES" :key="value" :value="value">{{ status.label }}</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_start_from" class="form-label">Início a partir de</label>
                    <input id="filter_start_from" v-model="filters.start_date_from" type="date" class="form-control">
                </div>
                <div class="col-md-4">
                    <label for="filter_start_to" class="form-label">Início até</label>
                    <input id="filter_start_to" v-model="filters.start_date_to" type="date" class="form-control">
                </div>
                <div class="col-md-4 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">Buscar</button>
                    <button type="button" class="btn btn-outline-secondary" @click="emit('clear')">Limpar</button>
                </div>
            </form>
        </div>
    </div>
</template>
