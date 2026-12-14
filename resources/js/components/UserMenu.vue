<script setup lang="ts">
import AngleDown from '@primeicons/vue/angle-down';
import Shield from '@primeicons/vue/shield';
import SignOut from '@primeicons/vue/sign-out';
import { router, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Menu from 'primevue/menu';
import { computed, ref } from 'vue';
import { logout } from '@/routes';
import { edit as securityEdit } from '@/routes/security';

const page = usePage();
const user = computed(() => page.props.auth.user);
const menu = ref<InstanceType<typeof Menu>>();

const items = [
    {
        label: 'Segurança',
        icon: Shield,
        command: () => router.visit(securityEdit()),
    },
    {
        label: 'Sair',
        icon: SignOut,
        command: () => router.visit(logout()),
    },
];

const toggle = (event: Event): void => {
    menu.value?.toggle(event);
};
</script>

<template>
    <div class="user-menu">
        <Button
            type="button"
            variant="text"
            severity="secondary"
            aria-haspopup="true"
            aria-controls="user-menu"
            @click="toggle"
        >
            <span class="user-menu__name">{{ user?.name }}</span>
            <AngleDown :size="14" aria-hidden="true" />
        </Button>
        <Menu id="user-menu" ref="menu" :model="items" popup />
    </div>
</template>

<style scoped>
.user-menu__name {
    max-width: 12rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
</style>
