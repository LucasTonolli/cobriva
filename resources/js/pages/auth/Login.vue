<script setup lang="ts">
import Spinner from '@primeicons/vue/spinner';
import { Head, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Password from 'primevue/password';
import InputError from '@/components/InputError.vue';
import { store } from '@/routes/login';

defineOptions({
    layout: {
        title: 'Entrar',
        description: 'Informe seu e-mail e sua senha para acessar.',
    },
});

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = (): void => {
    form.submit(store(), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <form class="stack" novalidate @submit.prevent="submit">
        <Head title="Entrar" />

        <Message v-if="status" severity="success">{{ status }}</Message>

        <div class="field">
            <label for="email">E-mail</label>
            <InputText
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                autofocus
                required
                fluid
                :invalid="Boolean(form.errors.email)"
                aria-describedby="email-error"
            />
            <InputError id="email-error" :message="form.errors.email" />
        </div>

        <div class="field">
            <label for="password">Senha</label>
            <Password
                v-model="form.password"
                inputId="password"
                :feedback="false"
                toggleMask
                fluid
                required
                autocomplete="current-password"
                :invalid="Boolean(form.errors.password)"
            />
            <InputError :message="form.errors.password" />
        </div>

        <div class="field-row">
            <Checkbox v-model="form.remember" inputId="remember" binary />
            <label for="remember">Manter conectado</label>
        </div>

        <Button type="submit" fluid :disabled="form.processing">
            <Spinner
                v-if="form.processing"
                class="icon-spin"
                aria-hidden="true"
            />
            Entrar
        </Button>
    </form>
</template>
