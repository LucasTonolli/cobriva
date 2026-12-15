import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { Component } from 'vue';

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon: Component;
    /** Count shown next to the title, hidden when zero. */
    badge?: number;
};

export type FlashToast = {
    type: 'success' | 'info' | 'warn' | 'error';
    message: string;
};
