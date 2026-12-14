import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { Component } from 'vue';

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon: Component;
};

export type FlashToast = {
    type: 'success' | 'info' | 'warn' | 'error';
    message: string;
};
