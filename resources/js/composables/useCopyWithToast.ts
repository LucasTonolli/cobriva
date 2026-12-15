import { useToast } from 'primevue/usetoast';
import { copyToClipboard } from '@/lib/clipboard';

/**
 * Copy text to the clipboard and tell the user how it went with a toast.
 */
export function useCopyWithToast(): {
    copy: (text: string, successMessage: string) => Promise<void>;
} {
    const toast = useToast();

    const copy = async (
        text: string,
        successMessage: string,
    ): Promise<void> => {
        const isCopied = await copyToClipboard(text);

        toast.add(
            isCopied
                ? { severity: 'success', summary: successMessage, life: 3000 }
                : {
                      severity: 'error',
                      summary:
                          'Não foi possível copiar. Selecione o texto e copie manualmente.',
                      life: 4000,
                  },
        );
    };

    return { copy };
}
