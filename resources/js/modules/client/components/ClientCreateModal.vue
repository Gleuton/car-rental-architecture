<script setup>
import ClientFormFields from '@modules/client/components/ClientFormFields.vue';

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
});
</script>

<template>
    <button
        class="btn btn-primary"
        data-bs-toggle="modal"
        :data-bs-target="`#${modalId}`"
        type="button"
    >
        Cadastrar Cliente
    </button>

    <modal-component title="Cadastrar Cliente" :modal-id="modalId">
        <template #body>
            <form @submit.prevent="">
                <ClientFormFields :client="formPayload" id-prefix="create_client" />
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
