<script setup lang="ts">
import Spinner from '@primeicons/vue/spinner';
import { Head, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Password from 'primevue/password';
import { computed } from 'vue';
import type { InputHTMLAttributes } from 'vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import PageHeader from '@/components/PageHeader.vue';
import SectionHeader from '@/components/SectionHeader.vue';

type Props = {
    passwordRules: string;
} & ManageTwoFactorProps;

const props = defineProps<Props>();

/**
 * Lets password managers generate passwords that follow the server rules.
 */
const newPasswordInputProps = computed(
    () => ({ passwordrules: props.passwordRules }) as InputHTMLAttributes,
);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submit = (): void => {
    form.submit(SecurityController.update(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset(),
    });
};
</script>

<template>
    <div class="security">
        <Head title="Segurança" />
        <PageHeader
            title="Segurança"
            description="Senha de acesso e autenticação em dois fatores."
        />

        <section class="security__section">
            <SectionHeader
                title="Trocar senha"
                description="Use uma senha longa e aleatória para manter a conta segura."
            />

            <form class="stack" novalidate @submit.prevent="submit">
                <div class="field">
                    <label for="current_password">Senha atual</label>
                    <Password
                        v-model="form.current_password"
                        inputId="current_password"
                        :feedback="false"
                        toggleMask
                        fluid
                        autocomplete="current-password"
                        :invalid="Boolean(form.errors.current_password)"
                    />
                    <InputError :message="form.errors.current_password" />
                </div>

                <div class="field">
                    <label for="password">Nova senha</label>
                    <Password
                        v-model="form.password"
                        inputId="password"
                        :feedback="false"
                        toggleMask
                        fluid
                        autocomplete="new-password"
                        :inputProps="newPasswordInputProps"
                        :invalid="Boolean(form.errors.password)"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="field">
                    <label for="password_confirmation"
                        >Confirme a nova senha</label
                    >
                    <Password
                        v-model="form.password_confirmation"
                        inputId="password_confirmation"
                        :feedback="false"
                        toggleMask
                        fluid
                        autocomplete="new-password"
                        :inputProps="newPasswordInputProps"
                        :invalid="Boolean(form.errors.password_confirmation)"
                    />
                    <InputError :message="form.errors.password_confirmation" />
                </div>

                <div>
                    <Button type="submit" :disabled="form.processing">
                        <Spinner
                            v-if="form.processing"
                            class="icon-spin"
                            aria-hidden="true"
                        />
                        Salvar senha
                    </Button>
                </div>
            </form>
        </section>

        <ManageTwoFactor
            class="security__section"
            :can-manage-two-factor="canManageTwoFactor"
            :requires-confirmation="requiresConfirmation"
            :two-factor-enabled="twoFactorEnabled"
        />
    </div>
</template>

<style scoped>
.security {
    display: flex;
    max-width: 36rem;
    flex-direction: column;
    gap: var(--cobriva-space-6);
}

.security__section {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-4);
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}
</style>
