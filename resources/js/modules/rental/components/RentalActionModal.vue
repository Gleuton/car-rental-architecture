<script setup>
import { computed } from 'vue';
import { RENTAL_ACTIONS, RENTAL_ACTION_MODAL_ID } from '@modules/rental/composables/useRentalActions.js';

const emit = defineEmits(['confirm', 'close']);

const props = defineProps({
    pendingAction: {
        type: Object,
        required: true,
    },
    alerts: {
        type: Array,
        default: () => [],
    },
    isRunning: {
        type: Boolean,
        default: false,
    },
});

const action = computed(() => RENTAL_ACTIONS[props.pendingAction.type]);
</script>

<template>
    <modal-component :title="action?.title ?? 'Locação'" :modal-id="RENTAL_ACTION_MODAL_ID">
        <template #body>
            <p v-if="action">{{ action.question }}</p>
            <div v-if="pendingAction.type === 'returnCar'" class="mb-3">
                <label for="rental_final_km" class="form-label">Km final</label>
                <input
                    id="rental_final_km"
                    v-model="pendingAction.finalKm"
                    type="number"
                    class="form-control"
                    :min="pendingAction.initialKm ?? 0"
                    required
                >
                <div v-if="pendingAction.initialKm !== null" class="form-text">Km na retirada: {{ pendingAction.initialKm }}</div>
            </div>
            <div
                v-for="(alert, index) in alerts"
                :key="alert + index"
                class="alert alert-danger"
                role="alert"
            >
                {{ alert }}
            </div>
        </template>
        <template #footer>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" @click="emit('close')">
                Voltar
            </button>
            <button
                v-if="action"
                type="button"
                class="btn"
                :class="action.buttonClass"
                :disabled="isRunning"
                @click="emit('confirm')"
            >
                {{ action.confirmLabel }}
            </button>
        </template>
    </modal-component>
</template>
