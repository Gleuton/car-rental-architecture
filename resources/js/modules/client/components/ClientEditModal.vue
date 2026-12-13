<script setup>
import ClientFormFields from '@modules/client/components/ClientFormFields.vue';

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
});
</script>

<template>
    <modal-component title="Editar Cliente" modal-id="editClient">
        <template #body>
            <form @submit.prevent="">
                <ClientFormFields :client="editInfo" id-prefix="edit_client" />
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
