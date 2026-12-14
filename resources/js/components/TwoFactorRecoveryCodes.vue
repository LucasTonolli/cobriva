<script setup lang="ts">
import Eye from '@primeicons/vue/eye';
import EyeSlash from '@primeicons/vue/eye-slash';
import Refresh from '@primeicons/vue/refresh';
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Message from 'primevue/message';
import { ref } from 'vue';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { regenerateRecoveryCodes } from '@/routes/two-factor';

const { recoveryCodesList, fetchRecoveryCodes, errors } = useTwoFactorAuth();
const isVisible = ref(false);
const regenerateForm = useForm({});

const toggleVisibility = async (): Promise<void> => {
    if (!isVisible.value && !recoveryCodesList.value.length) {
        await fetchRecoveryCodes();
    }

    isVisible.value = !isVisible.value;
};

const regenerate = (): void => {
    regenerateForm.submit(regenerateRecoveryCodes(), {
        preserveScroll: true,
        onSuccess: () => fetchRecoveryCodes(),
    });
};
</script>

<template>
    <div class="recovery-codes">
        <h3>Códigos de recuperação</h3>
        <p class="text-muted">
            Permitem recuperar o acesso se você perder o aplicativo
            autenticador. Guarde-os em um gerenciador de senhas. Cada código
            vale uma única vez.
        </p>

        <div class="recovery-codes__actions">
            <Button
                type="button"
                variant="outlined"
                severity="secondary"
                @click="toggleVisibility"
            >
                <component
                    :is="isVisible ? EyeSlash : Eye"
                    aria-hidden="true"
                />
                {{ isVisible ? 'Ocultar códigos' : 'Ver códigos' }}
            </Button>
            <Button
                v-if="isVisible && recoveryCodesList.length"
                type="button"
                variant="outlined"
                severity="secondary"
                :disabled="regenerateForm.processing"
                @click="regenerate"
            >
                <Refresh aria-hidden="true" />
                Gerar novos códigos
            </Button>
        </div>

        <template v-if="isVisible">
            <Message v-for="error in errors" :key="error" severity="error">
                {{ error }}
            </Message>
            <ul v-if="!errors.length" class="recovery-codes__list">
                <li v-for="code in recoveryCodesList" :key="code">
                    <code>{{ code }}</code>
                </li>
            </ul>
        </template>
    </div>
</template>

<style scoped>
.recovery-codes {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-3);
    padding-top: var(--cobriva-space-4);
    border-top: 1px solid var(--cobriva-border);
}

.recovery-codes__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--cobriva-space-2);
}

.recovery-codes__list {
    display: grid;
    gap: var(--cobriva-space-1);
    margin: 0;
    padding: var(--cobriva-space-4);
    border-radius: var(--cobriva-radius-md);
    background: var(--cobriva-surface-muted);
    list-style: none;
}
</style>
