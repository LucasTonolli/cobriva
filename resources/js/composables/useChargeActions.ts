import { router } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';
import ChargeController from '@/actions/App/Http/Controllers/ChargeController';
import { formatMoney } from '@/lib/format';
import type { Charge } from '@/types/charge';

export type UseChargeActionsReturn = {
    confirmPay: (charge: Charge) => void;
    confirmCancel: (charge: Charge) => void;
    confirmSendNow: (charge: Charge) => void;
};

const rejectProps = {
    label: 'Voltar',
    severity: 'secondary',
    variant: 'outlined',
};

/**
 * Actions of a charge (mark as paid, cancel, send now), each behind a confirmation.
 * The server redirects back, so the user stays on the page they acted from.
 */
export function useChargeActions(): UseChargeActionsReturn {
    const confirm = useConfirm();

    const confirmPay = (charge: Charge): void => {
        confirm.require({
            header: 'Marcar como paga',
            message: `Confirmar o pagamento de ${formatMoney(charge.amount_cents)} por ${charge.contact.name}? Esta ação não pode ser desfeita.`,
            rejectProps,
            acceptProps: { label: 'Marcar como paga' },
            accept: () => {
                router.visit(ChargeController.pay(charge.id), {
                    preserveScroll: true,
                });
            },
        });
    };

    const confirmCancel = (charge: Charge): void => {
        confirm.require({
            header: 'Cancelar cobrança',
            message: `Cancelar a cobrança "${charge.description}"? Ela não será enviada, e a ação não pode ser desfeita.`,
            rejectProps,
            acceptProps: { label: 'Cancelar cobrança', severity: 'danger' },
            accept: () => {
                router.visit(ChargeController.cancel(charge.id), {
                    preserveScroll: true,
                });
            },
        });
    };

    const confirmSendNow = (charge: Charge): void => {
        confirm.require({
            header: 'Enviar agora',
            message: `Enviar agora a cobrança "${charge.description}" para ${charge.contact.name}? A data e o horário de envio passam a ser o momento atual.`,
            rejectProps,
            acceptProps: { label: 'Enviar agora' },
            accept: () => {
                router.visit(ChargeController.sendNow(charge.id), {
                    preserveScroll: true,
                });
            },
        });
    };

    return { confirmPay, confirmCancel, confirmSendNow };
}
