<script setup lang="ts">
import ShieldCheck from '@primeicons/vue/shield';
import Spinner from '@primeicons/vue/spinner';
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Message from 'primevue/message';
import { onUnmounted, ref } from 'vue';
import SectionHeader from '@/components/SectionHeader.vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const isSetupModalOpen = ref(false);
const enableForm = useForm({});
const disableForm = useForm({});

const enableTwoFactor = (): void => {
    enableForm.submit(enable(), {
        preserveScroll: true,
        onSuccess: () => {
            isSetupModalOpen.value = true;
        },
    });
};

const disableTwoFactor = (): void => {
    disableForm.submit(disable(), { preserveScroll: true });
};

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <section v-if="canManageTwoFactor">
        <SectionHeader
            title="Autenticação em dois fatores"
            description="Peça um código do aplicativo autenticador a cada login."
        />

        <template v-if="!twoFactorEnabled">
            <Message severity="secondary" variant="simple">
                Ao ativar, o login vai pedir um código gerado por um aplicativo
                autenticador (TOTP) no seu celular.
            </Message>

            <div>
                <Button
                    v-if="hasSetupData"
                    type="button"
                    @click="isSetupModalOpen = true"
                >
                    <ShieldCheck aria-hidden="true" />
                    Continuar a configuração
                </Button>
                <Button
                    v-else
                    type="button"
                    :disabled="enableForm.processing"
                    @click="enableTwoFactor"
                >
                    <Spinner
                        v-if="enableForm.processing"
                        class="icon-spin"
                        aria-hidden="true"
                    />
                    Ativar
                </Button>
            </div>
        </template>

        <template v-else>
            <Message severity="success" variant="simple">
                A autenticação em dois fatores está ativa.
            </Message>

            <div>
                <Button
                    type="button"
                    severity="danger"
                    variant="outlined"
                    :disabled="disableForm.processing"
                    @click="disableTwoFactor"
                >
                    Desativar
                </Button>
            </div>

            <TwoFactorRecoveryCodes />
        </template>

        <TwoFactorSetupModal
            v-model:is-open="isSetupModalOpen"
            :requires-confirmation="requiresConfirmation"
            :two-factor-enabled="twoFactorEnabled"
        />
    </section>
</template>
