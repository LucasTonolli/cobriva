<script setup lang="ts">
import Plus from '@primeicons/vue/plus';
import Spinner from '@primeicons/vue/spinner';
import Trash from '@primeicons/vue/trash';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import SettingsController from '@/actions/App/Http/Controllers/Settings/SettingsController';
import WebhookEventController from '@/actions/App/Http/Controllers/Settings/WebhookEventController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import PixKeyFields from '@/components/PixKeyFields.vue';
import SectionHeader from '@/components/SectionHeader.vue';
import { toPixKeyInputValue } from '@/lib/pixKey';
import type { PixKeyType, PixKeyTypeOption } from '@/lib/pixKey';

type Settings = {
    pix_key_type: PixKeyType | null;
    pix_key: string | null;
    pix_receiver_name: string | null;
    pix_receiver_city: string | null;
    send_slots: string[];
};

const props = defineProps<{
    settings: Settings;
    pixKeyTypes: PixKeyTypeOption[];
}>();

const FIRST_SLOT = '09:00';
const LAST_SLOT = '18:00';

const form = useForm({
    pix_key_type: props.settings.pix_key_type,
    pix_key: toPixKeyInputValue(
        props.settings.pix_key_type,
        props.settings.pix_key,
    ),
    pix_receiver_name: props.settings.pix_receiver_name ?? '',
    pix_receiver_city: props.settings.pix_receiver_city ?? '',
    send_slots: [...props.settings.send_slots],
});

/**
 * Each type has its own format, so the errors of the previous type are cleared.
 */
const changePixKeyType = (): void => {
    form.clearErrors('pix_key_type', 'pix_key');
};

/**
 * Errors of each send slot come keyed by position (send_slots.0, send_slots.1…).
 */
const slotError = (index: number): string | undefined =>
    (form.errors as Record<string, string | undefined>)[`send_slots.${index}`];

const addSlot = (): void => {
    form.send_slots.push('');
};

const removeSlot = (index: number): void => {
    form.send_slots.splice(index, 1);
    form.clearErrors();
};

const submit = (): void => {
    form.submit(SettingsController.update(), {
        preserveScroll: true,
        onSuccess: (page) => {
            const saved = (page.props as unknown as { settings: Settings })
                .settings;
            form.pix_key = toPixKeyInputValue(
                saved.pix_key_type,
                saved.pix_key,
            );
            form.send_slots = [...saved.send_slots];
            form.defaults();
        },
    });
};
</script>

<template>
    <div>
        <Head title="Configurações" />
        <PageHeader
            title="Configurações"
            description="Dados do recebedor Pix e horários de envio."
        />

        <form class="settings" novalidate @submit.prevent="submit">
            <section class="settings__section">
                <SectionHeader
                    title="Recebedor Pix"
                    description="Usados para gerar o código Pix Copia e Cola de cada cobrança."
                />

                <div class="settings__panel settings__fields">
                    <PixKeyFields
                        v-model:type="form.pix_key_type"
                        v-model:pixKey="form.pix_key"
                        :types="pixKeyTypes"
                        :typeError="form.errors.pix_key_type"
                        :keyError="form.errors.pix_key"
                        @typeChange="changePixKeyType"
                    />

                    <div class="field">
                        <label for="pix_receiver_name">Nome do recebedor</label>
                        <InputText
                            id="pix_receiver_name"
                            v-model="form.pix_receiver_name"
                            fluid
                            maxlength="25"
                            aria-describedby="pix_receiver_name-help"
                            :invalid="Boolean(form.errors.pix_receiver_name)"
                        />
                        <small id="pix_receiver_name-help" class="text-muted">
                            Até 25 caracteres ({{
                                form.pix_receiver_name.length
                            }}/25).
                        </small>
                        <InputError :message="form.errors.pix_receiver_name" />
                    </div>

                    <div class="field">
                        <label for="pix_receiver_city"
                            >Cidade do recebedor</label
                        >
                        <InputText
                            id="pix_receiver_city"
                            v-model="form.pix_receiver_city"
                            fluid
                            maxlength="15"
                            aria-describedby="pix_receiver_city-help"
                            :invalid="Boolean(form.errors.pix_receiver_city)"
                        />
                        <small id="pix_receiver_city-help" class="text-muted">
                            Até 15 caracteres ({{
                                form.pix_receiver_city.length
                            }}/15).
                        </small>
                        <InputError :message="form.errors.pix_receiver_city" />
                    </div>
                </div>
            </section>

            <section class="settings__section">
                <SectionHeader
                    title="Horários de envio"
                    :description="`Horários do dia em que as cobranças podem ser enviadas, entre ${FIRST_SLOT} e ${LAST_SLOT}.`"
                />

                <div class="settings__panel stack">
                    <ul class="settings__slots">
                        <li
                            v-for="(_, index) in form.send_slots"
                            :key="index"
                            class="field"
                        >
                            <div class="field-row">
                                <label
                                    :for="`send_slot_${index}`"
                                    class="visually-hidden"
                                >
                                    Horário {{ index + 1 }}
                                </label>
                                <InputText
                                    :id="`send_slot_${index}`"
                                    v-model="form.send_slots[index]"
                                    type="time"
                                    :min="FIRST_SLOT"
                                    :max="LAST_SLOT"
                                    step="60"
                                    fluid
                                    class="tabular-nums"
                                    :invalid="Boolean(slotError(index))"
                                />
                                <Button
                                    type="button"
                                    variant="text"
                                    severity="secondary"
                                    :aria-label="`Remover horário ${index + 1}`"
                                    @click="removeSlot(index)"
                                >
                                    <Trash aria-hidden="true" />
                                </Button>
                            </div>
                            <InputError :message="slotError(index)" />
                        </li>
                    </ul>

                    <InputError :message="form.errors.send_slots" />

                    <div>
                        <Button
                            type="button"
                            variant="outlined"
                            severity="secondary"
                            @click="addSlot"
                        >
                            <Plus aria-hidden="true" />
                            Adicionar horário
                        </Button>
                    </div>
                </div>
            </section>

            <div class="settings__actions">
                <Button type="submit" :disabled="form.processing">
                    <Spinner
                        v-if="form.processing"
                        class="icon-spin"
                        aria-hidden="true"
                    />
                    Salvar configurações
                </Button>
            </div>
        </form>

        <section class="settings__section settings__diagnostics">
            <SectionHeader
                title="Diagnóstico"
                description="Webhooks recebidos da Meta, para conferir entregas, leituras e status de templates."
            />

            <div class="settings__panel">
                <Link :href="WebhookEventController.index()">
                    Ver o log de webhooks
                </Link>
            </div>
        </section>
    </div>
</template>

<style scoped>
.settings {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-8);
}

/* Section title on the left, fields on the right; stacked on small screens. */
.settings__section {
    display: grid;
    gap: var(--cobriva-space-4);
}

.settings__panel {
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.settings__fields {
    display: grid;
    gap: var(--cobriva-space-5) var(--cobriva-space-4);
}

.settings__slots {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(10rem, 1fr));
    gap: var(--cobriva-space-3) var(--cobriva-space-4);
    margin: 0;
    padding: 0;
    list-style: none;
}

.settings__diagnostics {
    margin-top: var(--cobriva-space-8);
}

.settings__actions {
    display: flex;
    justify-content: flex-end;
}

@media (min-width: 40rem) {
    .settings__fields {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 64rem) {
    .settings__section {
        grid-template-columns: minmax(0, 18rem) minmax(0, 1fr);
        gap: var(--cobriva-space-8);
    }
}
</style>
