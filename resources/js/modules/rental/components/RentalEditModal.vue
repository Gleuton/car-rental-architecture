<script setup>
import RentalFormFields from '@modules/rental/components/RentalFormFields.vue';

const emit = defineEmits(['confirm', 'close']);

defineProps({
    editInfo: {
        type: Object,
        required: true,
    },
    alerts: {
        type: Array,
        default: () => [],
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
    <modal-component title="Editar Locação" modal-id="editRental">
        <template #body>
            <form @submit.prevent="">
                <RentalFormFields
                    :rental="editInfo"
                    id-prefix="edit_rental"
                    :clients="clients"
                    :cars="cars"
                    :car-label-of="carLabelOf"
                />
            </form>
            <div
                v-for="(alert, index) in alerts"
                :key="alert + index"
                class="alert alert-danger mt-3"
                role="alert"
            >
                {{ alert }}
            </div>
        </template>
        <template #footer>
            <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="emit('close')">
                Fechar
            </button>
            <button type="button" class="btn btn-primary" @click="emit('confirm')">
                Salvar
            </button>
        </template>
    </modal-component>
</template>
