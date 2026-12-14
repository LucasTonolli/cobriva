<script setup lang="ts">
import Spinner from '@primeicons/vue/spinner';
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputOtp from 'primevue/inputotp';
import InputText from 'primevue/inputtext';
import { computed, ref, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import { store } from '@/routes/two-factor/login';
import type { TwoFactorConfigContent } from '@/types';

const isRecoveryMode = ref(false);

const content = computed<TwoFactorConfigContent>(() =>
    isRecoveryMode.value
        ? {
              title: 'Código de recuperação',
              description:
                  'Informe um dos seus códigos de recuperação para acessar a conta.',
              buttonText: 'Usar o código do aplicativo autenticador',
          }
        : {
              title: 'Autenticação em dois fatores',
              description:
                  'Informe o código de 6 dígitos do seu aplicativo autenticador.',
              buttonText: 'Usar um código de recuperação',
          },
);

watchEffect(() => {
    setLayoutProps({
        title: content.value.title,
        description: content.value.description,
    });
});

const form = useForm({
    code: '',
    recovery_code: '',
});

const submit = (): void => {
    form.transform((data) =>
        isRecoveryMode.value
            ? { recovery_code: data.recovery_code }
            : { code: data.code },
    ).submit(store(), {
        onError: () => form.reset(),
    });
};

const toggleMode = (): void => {
    isRecoveryMode.value = !isRecoveryMode.value;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <form class="stack" novalidate @submit.prevent="submit">
        <Head title="Autenticação em dois fatores" />

        <div v-if="!isRecoveryMode" class="field two-factor__otp">
            <label id="code-label" class="visually-hidden">
                Código de autenticação
            </label>
            <InputOtp
                v-model="form.code"
                :length="6"
                integerOnly
                :disabled="form.processing"
                :invalid="Boolean(form.errors.code)"
                aria-labelledby="code-label"
            />
            <InputError :message="form.errors.code" />
        </div>

        <div v-else class="field">
            <label for="recovery_code">Código de recuperação</label>
            <InputText
                id="recovery_code"
                v-model="form.recovery_code"
                autocomplete="one-time-code"
                autofocus
                required
                fluid
                :invalid="Boolean(form.errors.recovery_code)"
            />
            <InputError :message="form.errors.recovery_code" />
        </div>

        <Button type="submit" fluid :disabled="form.processing">
            <Spinner
                v-if="form.processing"
                class="icon-spin"
                aria-hidden="true"
            />
            Continuar
        </Button>

        <Button type="button" variant="link" @click="toggleMode">
            {{ content.buttonText }}
        </Button>
    </form>
</template>

<style scoped>
.two-factor__otp {
    align-items: center;
}
</style>
