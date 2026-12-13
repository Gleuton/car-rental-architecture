<script setup>
import RentalFormFields from '@modules/rental/components/RentalFormFields.vue';

defineProps({
    modalId: {
        type: String,
        required: true,
    },
    formPayload: {
        type: Object,
        required: true,
    },
    resetForm: {
        type: Function,
        required: true,
    },
    submitForm: {
        type: Function,
        required: true,
    },
    isSubmitting: {
        type: Boolean,
        default: false,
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
    <button class="btn btn-primary" data-bs-toggle="modal" :data-bs-target="`#${modalId}`" type="button">
        Nova Locação
    </button>

    <modal-component title="Nova Locação" :modal-id="modalId">
        <template #body>
            <form @submit.prevent="">
                <RentalFormFields
                    :rental="formPayload"
                    id-prefix="create_rental"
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
            <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="resetForm()">
                Fechar
            </button>
            <button type="button" class="btn btn-primary" :disabled="isSubmitting" @click="submitForm()">
                Salvar
            </button>
        </template>
    </modal-component>
</template>
