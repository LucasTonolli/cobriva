<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { company } from '@/lib/company';
</script>

<template>
    <article class="privacy">
        <Head title="Política de Privacidade" />

        <header class="privacy__header">
            <h1>Política de Privacidade</h1>
            <p class="text-muted">Última atualização: 19/12/2026</p>
        </header>

        <section>
            <h2>Quem somos</h2>
            <p>
                O Cobriva é um serviço de envio de cobranças operado por
                {{ company.legalName }}, inscrita no CNPJ sob o nº
                {{ company.cnpj }}, que é a controladora dos dados pessoais
                tratados, nos termos da Lei Geral de Proteção de Dados (Lei nº
                13.709/2018, LGPD).
            </p>
        </section>

        <section>
            <h2>Dados que tratamos</h2>
            <p>De quem recebe cobranças pelo Cobriva, tratamos:</p>
            <ul>
                <li>nome, telefone (WhatsApp) e, quando informado, e-mail;</li>
                <li>
                    dados das cobranças: descrição, valor, vencimento e situação
                    do pagamento;
                </li>
                <li>
                    situação de entrega das mensagens (enviada, entregue, lida
                    ou com falha);
                </li>
                <li>
                    mensagens de texto enviadas ao nosso número de WhatsApp.
                    Imagens, documentos e outras mídias não são baixados nem
                    armazenados.
                </li>
            </ul>
        </section>

        <section>
            <h2>Para que usamos os dados</h2>
            <p>
                Os dados são usados apenas para enviar as cobranças por WhatsApp
                ou e-mail, exibir a página de pagamento via Pix, acompanhar a
                entrega das mensagens, registrar os pagamentos e ler as
                respostas recebidas. A base legal é a execução de contrato e o
                legítimo interesse na cobrança de valores devidos (art. 7º, V e
                IX, da LGPD). Não enviamos publicidade nem vendemos dados.
            </p>
        </section>

        <section>
            <h2>Página da cobrança</h2>
            <p>
                Cada cobrança tem um link próprio, difícil de adivinhar, que
                mostra o nome do recebedor, a descrição, o valor, o vencimento e
                os dados do Pix. A página nunca mostra o telefone nem o e-mail
                de quem recebe a cobrança e não é indexada por buscadores. Quem
                tiver o link consegue ver a cobrança, então não o compartilhe.
            </p>
        </section>

        <section>
            <h2>Com quem compartilhamos</h2>
            <p>
                Os dados são compartilhados apenas com os fornecedores
                necessários para o serviço funcionar:
            </p>
            <ul>
                <li>
                    Meta, pela API oficial do WhatsApp, no envio e recebimento
                    de mensagens;
                </li>
                <li>o provedor de e-mail transacional, no envio por e-mail;</li>
                <li>os provedores de hospedagem e de banco de dados.</li>
            </ul>
            <p>
                Alguns desses fornecedores mantêm servidores fora do Brasil, com
                as salvaguardas previstas na LGPD para a transferência
                internacional de dados.
            </p>
        </section>

        <section>
            <h2>Por quanto tempo guardamos</h2>
            <p>
                Os dados de contatos, cobranças e mensagens são guardados
                enquanto forem necessários para as finalidades acima ou para
                cumprir obrigações legais. Os registros técnicos de comunicação
                com o WhatsApp são apagados automaticamente após 30 dias.
            </p>
        </section>

        <section>
            <h2>Cookies</h2>
            <p>
                Usamos apenas os cookies essenciais ao funcionamento e à
                segurança do site. Não usamos cookies de publicidade nem de
                análise de navegação.
            </p>
        </section>

        <section>
            <h2>Segurança</h2>
            <p>
                O acesso aos dados é restrito ao operador do serviço, com senha
                e autenticação em dois fatores, e a comunicação é feita por
                conexão criptografada (HTTPS).
            </p>
        </section>

        <section>
            <h2>Seus direitos</h2>
            <p>
                Você pode pedir a confirmação do tratamento, o acesso, a
                correção, a anonimização ou a eliminação dos seus dados, além
                das demais garantias do art. 18 da LGPD. Para isso, ou para
                deixar de receber cobranças por WhatsApp ou e-mail, escreva para
                <a :href="`mailto:${company.email}`">{{ company.email }}</a>.
            </p>
        </section>

        <section>
            <h2>Alterações</h2>
            <p>
                Esta política pode ser atualizada. A data da última versão fica
                no topo desta página.
            </p>
        </section>
    </article>
</template>

<style scoped>
.privacy {
    display: flex;
    width: 100%;
    flex-direction: column;
    gap: var(--cobriva-space-6);
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.privacy__header {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-1);
}

.privacy h1 {
    font-size: 1.25rem;
    line-height: 1.75rem;
}

.privacy h2 {
    margin-bottom: var(--cobriva-space-2);
    font-size: 1rem;
    line-height: 1.5rem;
}

.privacy p + p,
.privacy ul + p {
    margin-top: var(--cobriva-space-2);
}

.privacy ul {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-1);
    margin-top: var(--cobriva-space-2);
    padding-left: var(--cobriva-space-6);
    list-style: disc;
}
</style>
