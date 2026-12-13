<script setup>
defineProps({
    client: {
        type: Object,
        required: true,
    },
    idPrefix: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <div class="row g-3">
        <div class="col-12">
            <label :for="`${idPrefix}_name`" class="form-label">Nome</label>
            <input :id="`${idPrefix}_name`" v-model="client.name" type="text" class="form-control" maxlength="255" required>
        </div>
        <div class="col-md-6">
            <label :for="`${idPrefix}_cpf`" class="form-label">CPF</label>
            <input :id="`${idPrefix}_cpf`" v-model="client.cpf" type="text" class="form-control" maxlength="14" placeholder="000.000.000-00" required>
        </div>
        <div class="col-md-6">
            <label :for="`${idPrefix}_phone`" class="form-label">Telefone (opcional)</label>
            <input :id="`${idPrefix}_phone`" v-model="client.phone" type="tel" class="form-control" maxlength="20" placeholder="(00) 00000-0000">
        </div>
        <div class="col-12">
            <label :for="`${idPrefix}_email`" class="form-label">E-mail</label>
            <input :id="`${idPrefix}_email`" v-model="client.email" type="email" class="form-control" maxlength="254" required>
        </div>
        <div class="col-md-6">
            <label :for="`${idPrefix}_driver_license_number`" class="form-label">Número da CNH</label>
            <input :id="`${idPrefix}_driver_license_number`" v-model="client.driver_license_number" type="text" class="form-control" maxlength="20" required>
        </div>
        <div class="col-md-6">
            <label :for="`${idPrefix}_driver_license_expires_at`" class="form-label">Validade da CNH</label>
            <input :id="`${idPrefix}_driver_license_expires_at`" v-model="client.driver_license_expires_at" type="date" class="form-control" required>
        </div>
    </div>
</template>
