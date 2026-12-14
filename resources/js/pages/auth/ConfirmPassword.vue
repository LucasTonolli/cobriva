<script setup lang="ts">
import Spinner from '@primeicons/vue/spinner';
import { Head, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Password from 'primevue/password';
import InputError from '@/components/InputError.vue';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: {
        title: 'Confirme sua senha',
        description:
            'Esta é uma área protegida. Confirme sua senha para continuar.',
    },
});

const form = useForm({
    password: '',
});

const submit = (): void => {
    form.submit(store(), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <form class="stack" novalidate @submit.prevent="submit">
        <Head title="Confirmar senha" />

        <div class="field">
            <label for="password">Senha</label>
            <Password
                v-model="form.password"
                inputId="password"
                :feedback="false"
                toggleMask
                fluid
                required
                autofocus
                autocomplete="current-password"
                :invalid="Boolean(form.errors.password)"
            />
            <InputError :message="form.errors.password" />
        </div>

        <Button type="submit" fluid :disabled="form.processing">
            <Spinner
                v-if="form.processing"
                class="icon-spin"
                aria-hidden="true"
            />
            Confirmar
        </Button>
    </form>
</template>
