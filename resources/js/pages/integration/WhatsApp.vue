<script setup lang="ts">
import CheckCircle from '@primeicons/vue/check-circle';
import Copy from '@primeicons/vue/copy';
import Spinner from '@primeicons/vue/spinner';
import Sync from '@primeicons/vue/sync';
import TimesCircle from '@primeicons/vue/times-circle';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Message from 'primevue/message';
import Tag from 'primevue/tag';
import { computed, ref } from 'vue';
import TestWhatsAppConnectionController from '@/actions/App/Http/Controllers/TestWhatsAppConnectionController';
import PageHeader from '@/components/PageHeader.vue';
import SectionHeader from '@/components/SectionHeader.vue';
import { useCopyWithToast } from '@/composables/useCopyWithToast';
import { index as templatesIndex } from '@/routes/templates';
import { index as webhookEventsIndex } from '@/routes/webhook-events';
import { index as whatsAppRequestsIndex } from '@/routes/whatsapp-requests';
import type { ConnectionCheck } from '@/types/whatsapp-request';

type CredentialCheck = {
    variable: string;
    configured: boolean;
};

const props = defineProps<{
    driver: string;
    graphVersion: string;
    webhookUrl: string;
    publicUrlBase: string;
    subscribedFields: string[];
    checks: CredentialCheck[];
    canTestConnection: boolean;
}>();

const isCloud = computed(() => props.driver === 'cloud');

const missingCount = computed(
    () => props.checks.filter((check) => !check.configured).length,
);

const { copy } = useCopyWithToast();

const copyWebhookUrl = (): Promise<void> =>
    copy(props.webhookUrl, 'URL do webhook copiada.');

const page = usePage();

const connectionCheck = computed(
    () => (page.flash.connectionCheck as ConnectionCheck | undefined) ?? null,
);

const QUALITY_LABELS: Record<string, string> = {
    GREEN: 'Alta',
    YELLOW: 'Média',
    RED: 'Baixa',
};

const qualityLabel = (rating: string | null): string =>
    rating === null ? '—' : (QUALITY_LABELS[rating] ?? rating);

const isTesting = ref(false);

const testConnection = (): void => {
    router.visit(TestWhatsAppConnectionController(), {
        preserveScroll: true,
        onStart: () => {
            isTesting.value = true;
        },
        onFinish: () => {
            isTesting.value = false;
        },
    });
};
</script>

<template>
    <div>
        <Head title="Integração WhatsApp" />
        <PageHeader
            title="Integração WhatsApp"
            description="Como conectar o Cobriva à Cloud API oficial da Meta, e o que já está configurado neste ambiente."
        />

        <div class="integration">
            <section class="integration__section">
                <SectionHeader
                    title="Situação"
                    description="Lida das variáveis de ambiente. Os valores nunca são exibidos."
                />

                <div class="integration__panel stack">
                    <Message v-if="!isCloud" severity="warn" :closable="false">
                        O envio está no modo de teste (<code>{{ driver }}</code
                        >): nenhuma mensagem sai para a Meta. Defina
                        <code>WHATSAPP_DRIVER=cloud</code> quando as credenciais
                        estiverem prontas.
                    </Message>
                    <Message
                        v-else-if="missingCount > 0"
                        severity="error"
                        :closable="false"
                    >
                        O modo <code>cloud</code> está ativo, mas faltam
                        credenciais. Os envios e os webhooks vão falhar.
                    </Message>

                    <dl class="integration__summary">
                        <div>
                            <dt>Modo de envio</dt>
                            <dd>
                                <Tag
                                    :value="isCloud ? 'Cloud API' : 'Teste'"
                                    :severity="isCloud ? 'success' : 'warn'"
                                />
                            </dd>
                        </div>
                        <div>
                            <dt>Versão da Graph API</dt>
                            <dd>
                                <code>{{ graphVersion }}</code>
                            </dd>
                        </div>
                    </dl>

                    <ul class="integration__checks">
                        <li
                            v-for="check in checks"
                            :key="check.variable"
                            class="integration__check"
                            :class="
                                check.configured
                                    ? 'is-configured'
                                    : 'is-missing'
                            "
                        >
                            <CheckCircle
                                v-if="check.configured"
                                :size="16"
                                aria-hidden="true"
                            />
                            <TimesCircle v-else :size="16" aria-hidden="true" />
                            <code>{{ check.variable }}</code>
                            <span class="integration__check-status">
                                {{
                                    check.configured
                                        ? 'Configurada'
                                        : 'Não configurada'
                                }}
                            </span>
                        </li>
                    </ul>

                    <div class="integration__test">
                        <Button
                            type="button"
                            :disabled="!canTestConnection || isTesting"
                            @click="testConnection"
                        >
                            <Spinner
                                v-if="isTesting"
                                class="icon-spin"
                                aria-hidden="true"
                            />
                            <Sync v-else aria-hidden="true" />
                            Testar conexão
                        </Button>
                        <p class="integration__hint">
                            <template v-if="canTestConnection">
                                Consulta o número e a conta na Meta, sem enviar
                                mensagem. As requisições aparecem no
                                <Link :href="whatsAppRequestsIndex()"
                                    >log da Cloud API</Link
                                >.
                            </template>
                            <template v-else>
                                Disponível no modo <code>cloud</code>, com
                                token, ID do número e ID da WABA preenchidos.
                            </template>
                        </p>
                    </div>

                    <dl
                        v-if="connectionCheck"
                        class="integration__summary integration__result"
                        aria-live="polite"
                    >
                        <div>
                            <dt>Nome verificado</dt>
                            <dd>{{ connectionCheck.verified_name }}</dd>
                        </div>
                        <div>
                            <dt>Número</dt>
                            <dd class="tabular-nums">
                                {{ connectionCheck.display_phone_number }}
                            </dd>
                        </div>
                        <div>
                            <dt>Qualidade</dt>
                            <dd>
                                {{
                                    qualityLabel(connectionCheck.quality_rating)
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt>Conta do WhatsApp Business</dt>
                            <dd>{{ connectionCheck.business_account_name }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="integration__section">
                <SectionHeader
                    title="Passo a passo"
                    description="Feito uma vez, no painel de desenvolvedores da Meta (developers.facebook.com) e no Gerenciador de Negócios."
                />

                <ol class="integration__panel integration__steps">
                    <li>
                        <h3>Crie o app na Meta</h3>
                        <p>
                            Em <em>Meus apps</em>, crie um app do tipo
                            <strong>Business</strong> vinculado ao seu portfólio
                            empresarial e adicione o produto
                            <strong>WhatsApp</strong>.
                        </p>
                    </li>
                    <li>
                        <h3>Conta do WhatsApp Business e número</h3>
                        <p>
                            Associe uma conta do WhatsApp Business (WABA) e
                            registre o número dedicado às cobranças. Em
                            <em>WhatsApp › Configuração da API</em>, anote o
                            <strong>ID do número de telefone</strong> e o
                            <strong>ID da conta do WhatsApp Business</strong>.
                        </p>
                    </li>
                    <li>
                        <h3>Token de acesso permanente</h3>
                        <p>
                            No Gerenciador de Negócios, crie um
                            <strong>usuário do sistema</strong> com acesso ao
                            app e à WABA e gere um token sem expiração com as
                            permissões
                            <code>whatsapp_business_messaging</code> e
                            <code>whatsapp_business_management</code>. O token
                            temporário do painel expira em 24 horas e não serve
                            para produção.
                        </p>
                    </li>
                    <li>
                        <h3>Chave secreta do app</h3>
                        <p>
                            Em <em>Configurações do app › Básico</em>, copie a
                            <strong>chave secreta do app</strong>. Ela valida a
                            assinatura (<code>X-Hub-Signature-256</code>) dos
                            webhooks.
                        </p>
                    </li>
                    <li>
                        <h3>Variáveis de ambiente</h3>
                        <p>
                            Preencha no ambiente (no Laravel Cloud, em
                            <em>Environment variables</em>) e publique de novo:
                        </p>
                        <pre class="integration__code">
WHATSAPP_DRIVER=cloud
WHATSAPP_ACCESS_TOKEN=…        # token do usuário do sistema
WHATSAPP_PHONE_NUMBER_ID=…     # ID do número de telefone
WHATSAPP_BUSINESS_ACCOUNT_ID=… # ID da WABA
WHATSAPP_APP_SECRET=…          # chave secreta do app
WHATSAPP_VERIFY_TOKEN=…        # texto aleatório criado por você</pre>
                    </li>
                    <li>
                        <h3>Webhook</h3>
                        <p>
                            Em <em>WhatsApp › Configuração</em>, informe a URL
                            de callback abaixo e, como token de verificação, o
                            mesmo valor de <code>WHATSAPP_VERIFY_TOKEN</code>. A
                            Meta só aceita URLs com HTTPS.
                        </p>
                        <div class="integration__copy">
                            <code class="integration__url">{{
                                webhookUrl
                            }}</code>
                            <Button
                                type="button"
                                variant="outlined"
                                severity="secondary"
                                @click="copyWebhookUrl"
                            >
                                <Copy aria-hidden="true" />
                                Copiar URL
                            </Button>
                        </div>
                        <p>Depois de verificar, assine os campos:</p>
                        <ul class="integration__fields">
                            <li v-for="field in subscribedFields" :key="field">
                                <code>{{ field }}</code>
                            </li>
                        </ul>
                        <p>
                            Os eventos recebidos aparecem no
                            <Link :href="webhookEventsIndex()"
                                >log de webhooks</Link
                            >.
                        </p>
                    </li>
                    <li>
                        <h3>Template da mensagem</h3>
                        <p>
                            Em
                            <Link :href="templatesIndex()">Templates</Link>,
                            crie o template e envie para aprovação. O botão
                            "Acessar cobrança" aponta para
                            <code>{{ publicUrlBase }}/…</code>. Esse domínio
                            fica fixo no template aprovado, então submeta pelo
                            ambiente de produção.
                        </p>
                    </li>
                </ol>
            </section>
        </div>
    </div>
</template>

<style scoped>
.integration {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-8);
    max-width: 48rem;
}

.integration__section {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-4);
}

.integration__panel {
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.integration__summary {
    display: flex;
    flex-wrap: wrap;
    gap: var(--cobriva-space-6);
    margin: 0;
}

.integration__summary dt {
    color: var(--cobriva-text-muted);
    font-size: 0.75rem;
    line-height: 1rem;
}

.integration__summary dd {
    margin: var(--cobriva-space-1) 0 0;
}

.integration__checks {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-2);
    margin: 0;
    padding: 0;
    list-style: none;
}

.integration__check {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--cobriva-space-2);
}

.integration__check.is-configured svg {
    color: var(--p-green-600);
}

.integration__check.is-missing svg {
    color: var(--p-red-600);
}

.integration__check-status {
    margin-left: auto;
    color: var(--cobriva-text-muted);
    font-size: 0.875rem;
}

.integration__test {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--cobriva-space-3);
    padding-top: var(--cobriva-space-4);
    border-top: 1px solid var(--cobriva-border);
}

.integration__hint {
    flex: 1 1 16rem;
    margin: 0;
    color: var(--cobriva-text-muted);
    font-size: 0.875rem;
}

.integration__result {
    padding: var(--cobriva-space-4);
    border-radius: var(--cobriva-radius-md);
    background: var(--cobriva-surface-muted);
}

.integration__steps {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-6);
    margin: 0;
    padding-left: calc(var(--cobriva-space-6) + 1.25rem);
}

.integration__steps > li {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-2);
}

.integration__steps > li::marker {
    color: var(--p-primary-color);
    font-weight: 600;
}

.integration__steps h3 {
    margin: 0;
    font-size: 1rem;
}

.integration__steps p {
    margin: 0;
}

.integration__code {
    margin: 0;
    padding: var(--cobriva-space-3) var(--cobriva-space-4);
    overflow-x: auto;
    border-radius: var(--cobriva-radius-md);
    background: var(--cobriva-surface-muted);
    font-family: var(--cobriva-font-mono);
    font-size: 0.8125rem;
}

.integration__copy {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--cobriva-space-3);
}

.integration__url {
    padding: var(--cobriva-space-2) var(--cobriva-space-3);
    border-radius: var(--cobriva-radius-md);
    background: var(--cobriva-surface-muted);
    font-family: var(--cobriva-font-mono);
    word-break: break-all;
}

.integration__fields {
    display: flex;
    flex-wrap: wrap;
    gap: var(--cobriva-space-2);
    margin: 0;
    padding: 0;
    list-style: none;
}
</style>
