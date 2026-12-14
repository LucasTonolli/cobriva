<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import { onMounted, onUnmounted } from 'vue';
import type { FlashToast } from '@/types';

const toast = useToast();
let removeListener: (() => void) | undefined;

onMounted(() => {
    removeListener = router.on('flash', (event) => {
        const data = (event as CustomEvent).detail?.flash?.toast as
            | FlashToast
            | undefined;

        if (data) {
            toast.add({
                severity: data.type,
                summary: data.message,
                life: 4000,
            });
        }
    });
});

onUnmounted(() => removeListener?.());
</script>

<template>
    <Toast position="top-right" />
</template>
