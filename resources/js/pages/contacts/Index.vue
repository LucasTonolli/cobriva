<script setup lang="ts">
import Pencil from '@primeicons/vue/pencil';
import Plus from '@primeicons/vue/plus';
import Spinner from '@primeicons/vue/spinner';
import Trash from '@primeicons/vue/trash';
import Undo from '@primeicons/vue/undo';
import { Head, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import InputMask from 'primevue/inputmask';
import InputText from 'primevue/inputtext';
import SelectButton from 'primevue/selectbutton';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref } from 'vue';
import ContactController from '@/actions/App/Http/Controllers/ContactController';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { formatPhone, toPhoneInput } from '@/lib/phone';

type Contact = {
    id: number;
    name: string;
    phone: string;
    email: string | null;
    deleted_at: string | null;
};

type Status = 'active' | 'deleted';

const props = defineProps<{
    contacts: Contact[];
    status: Status;
}>();

const statusOptions: { value: Status; label: string }[] = [
    { value: 'active', label: 'Ativos' },
    { value: 'deleted', label: 'Excluídos' },
];

const selectedStatus = ref<Status>(props.status);

const changeStatus = (status: Status): void => {
    router.visit(
        ContactController.index({
            query: status === 'deleted' ? { status } : {},
        }),
        { preserveState: true },
    );
};

const confirm = useConfirm();

const isDialogOpen = ref(false);
const editing = ref<Contact | null>(null);

const form = useForm({
    name: '',
    phone: '',
    email: '',
});

const dialogTitle = computed(() =>
    editing.value ? 'Editar contato' : 'Novo contato',
);

const openCreate = (): void => {
    editing.value = null;
    form.defaults({ name: '', phone: '', email: '' });
    form.reset();
    form.clearErrors();
    isDialogOpen.value = true;
};

const openEdit = (contact: Contact): void => {
    editing.value = contact;
    form.defaults({
        name: contact.name,
        phone: toPhoneInput(contact.phone),
        email: contact.email ?? '',
    });
    form.reset();
    form.clearErrors();
    isDialogOpen.value = true;
};

const submit = (): void => {
    const action = editing.value
        ? ContactController.update(editing.value.id)
        : ContactController.store();

    form.submit(action, {
        preserveScroll: true,
        onSuccess: () => {
            isDialogOpen.value = false;
        },
    });
};

const confirmDelete = (contact: Contact): void => {
    confirm.require({
        header: 'Excluir contato',
        message: `Excluir ${contact.name}? As cobranças e mensagens continuam visíveis, e o contato pode ser restaurado depois.`,
        rejectProps: {
            label: 'Cancelar',
            severity: 'secondary',
            variant: 'outlined',
        },
        acceptProps: {
            label: 'Excluir',
            severity: 'danger',
        },
        accept: () => {
            router.visit(ContactController.destroy(contact.id), {
                preserveScroll: true,
            });
        },
    });
};

const restore = (contact: Contact): void => {
    router.visit(ContactController.restore(contact.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <div>
        <Head title="Contatos" />
        <PageHeader
            title="Contatos"
            description="Pessoas que recebem as cobranças."
        />

        <div class="contacts__toolbar">
            <SelectButton
                v-model="selectedStatus"
                :options="statusOptions"
                optionLabel="label"
                optionValue="value"
                :allowEmpty="false"
                aria-label="Mostrar contatos"
                @change="changeStatus($event.value)"
            />
            <Button
                v-if="status === 'active'"
                type="button"
                @click="openCreate"
            >
                <Plus aria-hidden="true" />
                Novo contato
            </Button>
        </div>

        <EmptyState
            v-if="contacts.length === 0"
            :message="
                status === 'deleted'
                    ? 'Nenhum contato excluído.'
                    : 'Nenhum contato cadastrado ainda.'
            "
        />

        <div v-else class="contacts__panel">
            <DataTable :value="contacts" dataKey="id">
                <Column field="name" header="Nome" />
                <Column header="Telefone">
                    <template #body="{ data }">
                        <span class="tabular-nums">
                            {{ formatPhone((data as Contact).phone) }}
                        </span>
                    </template>
                </Column>
                <Column header="E-mail">
                    <template #body="{ data }">
                        <span v-if="(data as Contact).email">
                            {{ (data as Contact).email }}
                        </span>
                        <span v-else class="text-muted">—</span>
                    </template>
                </Column>
                <Column header="Ações" class="contacts__actions-column">
                    <template #body="{ data }">
                        <div class="contacts__actions">
                            <template v-if="status === 'active'">
                                <Button
                                    type="button"
                                    variant="text"
                                    severity="secondary"
                                    :aria-label="`Editar ${(data as Contact).name}`"
                                    @click="openEdit(data as Contact)"
                                >
                                    <Pencil aria-hidden="true" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="text"
                                    severity="danger"
                                    :aria-label="`Excluir ${(data as Contact).name}`"
                                    @click="confirmDelete(data as Contact)"
                                >
                                    <Trash aria-hidden="true" />
                                </Button>
                            </template>
                            <Button
                                v-else
                                type="button"
                                variant="text"
                                severity="secondary"
                                @click="restore(data as Contact)"
                            >
                                <Undo aria-hidden="true" />
                                Restaurar
                            </Button>
                        </div>
                    </template>
                </Column>
            </DataTable>
        </div>

        <Dialog
            v-model:visible="isDialogOpen"
            modal
            :header="dialogTitle"
            class="contacts__dialog"
        >
            <form
                id="contact-form"
                class="stack"
                novalidate
                @submit.prevent="submit"
            >
                <div class="field">
                    <label for="contact_name">Nome</label>
                    <InputText
                        id="contact_name"
                        v-model="form.name"
                        fluid
                        maxlength="100"
                        autocomplete="off"
                        autofocus
                        :invalid="Boolean(form.errors.name)"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="field">
                    <label for="contact_phone">Celular (WhatsApp)</label>
                    <InputMask
                        id="contact_phone"
                        v-model="form.phone"
                        mask="(99) 99999-9999"
                        placeholder="(11) 91234-5678"
                        :autoClear="false"
                        fluid
                        :pt="{
                            pcInputText: {
                                root: { inputmode: 'tel', autocomplete: 'off' },
                            },
                        }"
                        :invalid="Boolean(form.errors.phone)"
                    />
                    <InputError :message="form.errors.phone" />
                </div>

                <div class="field">
                    <label for="contact_email">E-mail (opcional)</label>
                    <InputText
                        id="contact_email"
                        v-model="form.email"
                        type="email"
                        inputmode="email"
                        fluid
                        maxlength="255"
                        autocomplete="off"
                        placeholder="nome@exemplo.com"
                        :invalid="Boolean(form.errors.email)"
                    />
                    <InputError :message="form.errors.email" />
                </div>
            </form>

            <template #footer>
                <Button
                    type="button"
                    variant="outlined"
                    severity="secondary"
                    @click="isDialogOpen = false"
                >
                    Cancelar
                </Button>
                <Button
                    type="submit"
                    form="contact-form"
                    :disabled="form.processing"
                >
                    <Spinner
                        v-if="form.processing"
                        class="icon-spin"
                        aria-hidden="true"
                    />
                    Salvar
                </Button>
            </template>
        </Dialog>
    </div>
</template>

<style scoped>
.contacts__toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--cobriva-space-4);
    margin-bottom: var(--cobriva-space-4);
}

.contacts__panel {
    overflow-x: auto;
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.contacts__actions {
    display: flex;
    justify-content: flex-end;
    gap: var(--cobriva-space-1);
}

:deep(.contacts__actions-column) {
    width: 1%;
    white-space: nowrap;
    text-align: right;
}

:global(.contacts__dialog) {
    width: min(28rem, calc(100vw - 2rem));
}
</style>
