<script setup>
defineProps({
    rental: {
        type: Object,
        required: true,
    },
    idPrefix: {
        type: String,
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
    <div class="row g-3">
        <div class="col-12">
            <label :for="`${idPrefix}_client`" class="form-label">Cliente</label>
            <select :id="`${idPrefix}_client`" v-model="rental.client_uuid" class="form-select" required>
                <option value="" disabled>Selecione o cliente</option>
                <option v-for="client in clients" :key="client.uuid" :value="client.uuid">{{ client.name }}</option>
            </select>
        </div>
        <div class="col-12">
            <label :for="`${idPrefix}_car`" class="form-label">Carro</label>
            <select :id="`${idPrefix}_car`" v-model="rental.car_uuid" class="form-select" required>
                <option value="" disabled>Selecione o carro</option>
                <option v-for="car in cars" :key="car.uuid" :value="car.uuid">{{ carLabelOf(car) }}</option>
            </select>
        </div>
        <div class="col-md-6">
            <label :for="`${idPrefix}_start`" class="form-label">Início</label>
            <input :id="`${idPrefix}_start`" v-model="rental.start_date" type="datetime-local" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label :for="`${idPrefix}_end`" class="form-label">Término</label>
            <input :id="`${idPrefix}_end`" v-model="rental.end_date" type="datetime-local" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label :for="`${idPrefix}_day_price`" class="form-label">Diária (R$)</label>
            <input :id="`${idPrefix}_day_price`" v-model="rental.day_price" type="number" min="0" step="0.01" class="form-control" required>
        </div>
    </div>
</template>
