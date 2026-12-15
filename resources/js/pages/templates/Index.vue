<script setup lang="ts">
import CheckCircle from '@primeicons/vue/check-circle';
import Clone from '@primeicons/vue/clone';
import ExclamationTriangle from '@primeicons/vue/exclamation-triangle';
import Pencil from '@primeicons/vue/pencil';
import Plus from '@primeicons/vue/plus';
import Refresh from '@primeicons/vue/refresh';
import Send from '@primeicons/vue/send';
import Spinner from '@primeicons/vue/spinner';
import { Head, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import Message from 'primevue/message';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';
import { useConfirm } from 'primevue/useconfirm';
import { computed, nextTick, ref } from 'vue';
import MessageTemplateController from '@/actions/App/Http/Controllers/MessageTemplateController';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { formatDateTime } from '@/lib/format';
import type { RouteDefinition } from '@/wayfinder';
import type { MessageTemplate, MessageTemplateStatus } from '@/types/template';

const props = defineProps<{
    templates: MessageTemplate[];
    variables: string[];
    maxLength: number;
    buttonText: string;
}>();

const SEVERITIES: Record<MessageTemplateStatus, string> = {
    rascunho: 'secondary',
    em_analise: 'info',
    aprovado: 'success',
    rejeitado: 'danger',
    pausado: 'warn',
};

const confirm = useConfirm();

type EditorMode = 'create' | 'edit' | 'version';

const isDialogOpen = ref(false);
const mode = ref<EditorMode>('create');
const editing = ref<MessageTemplate | null>(null);

const form = useForm({ body: '' });

const dialogTitle = computed(() => {
    switch (mode.value) {
        case 'edit':
            return `Editar rascunho (v${editing.value?.version})`;
        case 'version':
            return `Nova versão a partir da v${editing.value?.version}`;
        default:
            return 'Novo template';
    }
});

const openEditor = (
    editorMode: EditorMode,
    template: MessageTemplate | null = null,
): void => {
    mode.value = editorMode;
    editing.value = template;
    form.defaults({ body: template?.body ?? '' });
    form.reset();
    form.clearErrors();
    isDialogOpen.value = true;
};

const placeholderOf = (variable: string): string => `{{${variable}}}`;

/**
 * Insert a variable at the cursor position of the body.
 */
const insertVariable = async (variable: string): Promise<void> => {
    const placeholder = placeholderOf(variable);
    const element = document.getElementById(
        'template_body',
    ) as HTMLTextAreaElement | null;
    const start = element?.selectionStart ?? form.body.length;
    const end = element?.selectionEnd ?? form.body.length;

    form.body = form.body.slice(0, start) + placeholder + form.body.slice(end);

    await nextTick();
    element?.focus();
    element?.setSelectionRange(
        start + placeholder.length,
        start + placeholder.length,
    );
};

const submitEditor = (): void => {
    const action =
        mode.value === 'edit' && editing.value
            ? MessageTemplateController.update(editing.value.id)
            : MessageTemplateController.store();

    form.submit(action, {
        preserveScroll: true,
        onSuccess: () => {
            isDialogOpen.value = false;
        },
    });
};

const busyTemplateId = ref<number | null>(null);

const visit = (
    action: RouteDefinition<'post' | 'patch'>,
    template: MessageTemplate,
): void => {
    router.visit(action, {
        preserveScroll: true,
        onStart: () => {
            busyTemplateId.value = template.id;
        },
        onFinish: () => {
            busyTemplateId.value = null;
        },
    });
};

const confirmSubmit = (template: MessageTemplate): void => {
    confirm.require({
        header: 'Submeter à Meta',
        message: `Enviar ${template.name} para análise da Meta? Depois de submetido, o texto não pode mais ser alterado.`,
        rejectProps: {
            label: 'Cancelar',
            severity: 'secondary',
            variant: 'outlined',
        },
        acceptProps: { label: 'Submeter' },
        accept: () =>
            visit(MessageTemplateController.submit(template.id), template),
    });
};

const refreshStatus = (template: MessageTemplate): void => {
    visit(MessageTemplateController.refreshStatus(template.id), template);
};

const confirmActivate = (template: MessageTemplate): void => {
    const current = props.templates.find((item) => item.is_active);

    confirm.require({
        header: 'Ativar template',
        message: current
            ? `Ativar ${template.name}? As próximas cobranças passam a usá-lo no lugar de ${current.name}.`
            : `Ativar ${template.name}? As próximas cobranças passam a usá-lo.`,
        rejectProps: {
            label: 'Cancelar',
            severity: 'secondary',
            variant: 'outlined',
        },
        acceptProps: { label: 'Ativar' },
        accept: () =>
            visit(MessageTemplateController.activate(template.id), template),
    });
};
</script>

<template>
    <div>
        <Head title="Templates" />
        <PageHeader
            title="Templates"
            description="Mensagens usadas no envio das cobranças pelo WhatsApp."
        />

        <div class="templates__toolbar">
            <Button type="button" @click="openEditor('create')">
                <Plus aria-hidden="true" />
                Novo template
            </Button>
        </div>

        <EmptyState
            v-if="templates.length === 0"
            message="Nenhum template criado ainda."
        />

        <div v-else class="templates__panel">
            <DataTable :value="templates" dataKey="id">
                <Column header="Versão">
                    <template #body="{ data }">
                        <div class="templates__name">
                            <span class="tabular-nums">
                                {{ (data as MessageTemplate).name }}
                            </span>
                            <Tag
                                v-if="(data as MessageTemplate).is_active"
                                value="Ativo"
                                severity="success"
                                rounded
                            />
                        </div>
                    </template>
                </Column>
                <Column header="Mensagem">
                    <template #body="{ data }">
                        <p class="templates__body">
                            {{ (data as MessageTemplate).body }}
                        </p>
                    </template>
                </Column>
                <Column header="Status">
                    <template #body="{ data }">
                        <div class="templates__status">
                            <Tag
                                :value="(data as MessageTemplate).status.label"
                                :severity="
                                    SEVERITIES[
                                        (data as MessageTemplate).status.value
                                    ]
                                "
                            />
                            <span
                                v-if="
                                    (data as MessageTemplate).rejection_reason
                                "
                                class="text-muted templates__detail"
                            >
                                Motivo:
                                {{ (data as MessageTemplate).rejection_reason }}
                            </span>
                            <Message
                                v-if="
                                    (data as MessageTemplate)
                                        .has_changed_category
                                "
                                severity="warn"
                                variant="simple"
                                size="small"
                            >
                                <template #icon>
                                    <ExclamationTriangle aria-hidden="true" />
                                </template>
                                Categoria alterada pela Meta:
                                {{ (data as MessageTemplate).meta_category }}
                            </Message>
                            <span
                                v-if="(data as MessageTemplate).submitted_at"
                                class="text-muted templates__detail"
                            >
                                Submetido em
                                {{
                                    formatDateTime(
                                        (data as MessageTemplate)
                                            .submitted_at as string,
                                    )
                                }}
                            </span>
                        </div>
                    </template>
                </Column>
                <Column header="Ações" class="templates__actions-column">
                    <template #body="{ data }">
                        <div class="templates__actions">
                            <Button
                                v-if="(data as MessageTemplate).can_edit"
                                type="button"
                                variant="text"
                                severity="secondary"
                                :aria-label="`Editar ${(data as MessageTemplate).name}`"
                                @click="
                                    openEditor('edit', data as MessageTemplate)
                                "
                            >
                                <Pencil aria-hidden="true" />
                            </Button>
                            <Button
                                v-else
                                type="button"
                                variant="text"
                                severity="secondary"
                                :aria-label="`Criar nova versão a partir de ${(data as MessageTemplate).name}`"
                                @click="
                                    openEditor(
                                        'version',
                                        data as MessageTemplate,
                                    )
                                "
                            >
                                <Clone aria-hidden="true" />
                            </Button>
                            <Button
                                v-if="(data as MessageTemplate).can_submit"
                                type="button"
                                variant="text"
                                :disabled="busyTemplateId !== null"
                                @click="confirmSubmit(data as MessageTemplate)"
                            >
                                <Spinner
                                    v-if="
                                        busyTemplateId ===
                                        (data as MessageTemplate).id
                                    "
                                    class="icon-spin"
                                    aria-hidden="true"
                                />
                                <Send v-else aria-hidden="true" />
                                Submeter
                            </Button>
                            <Button
                                v-if="(data as MessageTemplate).can_refresh"
                                type="button"
                                variant="text"
                                severity="secondary"
                                :disabled="busyTemplateId !== null"
                                @click="refreshStatus(data as MessageTemplate)"
                            >
                                <Spinner
                                    v-if="
                                        busyTemplateId ===
                                        (data as MessageTemplate).id
                                    "
                                    class="icon-spin"
                                    aria-hidden="true"
                                />
                                <Refresh v-else aria-hidden="true" />
                                Atualizar status
                            </Button>
                            <Button
                                v-if="(data as MessageTemplate).can_activate"
                                type="button"
                                variant="text"
                                severity="success"
                                :disabled="busyTemplateId !== null"
                                @click="
                                    confirmActivate(data as MessageTemplate)
                                "
                            >
                                <CheckCircle aria-hidden="true" />
                                Ativar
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
            class="templates__dialog"
        >
            <form
                id="template-form"
                class="stack"
                novalidate
                @submit.prevent="submitEditor"
            >
                <Message
                    v-if="mode === 'version'"
                    severity="info"
                    variant="simple"
                    size="small"
                >
                    Templates já submetidos não são alterados. Esta edição cria
                    uma nova versão em rascunho, e a versão ativa continua em
                    uso até a nova ser aprovada e ativada.
                </Message>

                <div class="field">
                    <label for="template_body">Mensagem</label>
                    <Textarea
                        id="template_body"
                        v-model="form.body"
                        rows="6"
                        autoResize
                        fluid
                        :maxlength="maxLength"
                        autofocus
                        aria-describedby="template_body_help"
                        :invalid="Boolean(form.errors.body)"
                    />
                    <InputError :message="form.errors.body" />
                </div>

                <div id="template_body_help" class="stack templates__help">
                    <div class="templates__variables">
                        <span class="text-muted">Inserir variável:</span>
                        <Button
                            v-for="variable in variables"
                            :key="variable"
                            type="button"
                            size="small"
                            variant="outlined"
                            severity="secondary"
                            @click="insertVariable(variable)"
                        >
                            {{ placeholderOf(variable) }}
                        </Button>
                    </div>
                    <p class="text-muted">
                        Cada variável pode aparecer uma vez, e a mensagem não
                        pode começar nem terminar com uma variável. Toda
                        mensagem leva o botão “{{ buttonText }}”, que abre a
                        página pública da cobrança.
                    </p>
                    <p class="text-muted tabular-nums">
                        {{ form.body.length }}/{{ maxLength }} caracteres
                    </p>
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
                    form="template-form"
                    :disabled="form.processing"
                >
                    <Spinner
                        v-if="form.processing"
                        class="icon-spin"
                        aria-hidden="true"
                    />
                    Salvar rascunho
                </Button>
            </template>
        </Dialog>
    </div>
</template>

<style scoped>
.templates__toolbar {
    display: flex;
    justify-content: flex-end;
    margin-bottom: var(--cobriva-space-4);
}

.templates__panel {
    overflow-x: auto;
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.templates__name {
    display: flex;
    align-items: center;
    gap: var(--cobriva-space-2);
    white-space: nowrap;
}

.templates__body {
    margin: 0;
    max-width: 32rem;
    white-space: pre-line;
}

.templates__status {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: var(--cobriva-space-1);
}

.templates__detail {
    font-size: 0.875rem;
}

.templates__actions {
    display: flex;
    justify-content: flex-end;
    gap: var(--cobriva-space-1);
}

:deep(.templates__actions-column) {
    width: 1%;
    white-space: nowrap;
    text-align: right;
}

.templates__help p {
    margin: 0;
    font-size: 0.875rem;
}

.templates__variables {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--cobriva-space-2);
}

:global(.templates__dialog) {
    width: min(36rem, calc(100vw - 2rem));
}
</style>
