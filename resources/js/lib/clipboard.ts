/**
 * Copy text to the clipboard.
 *
 * The Clipboard API exists only in secure contexts (HTTPS or localhost), so
 * pages served over plain HTTP, such as the local Herd site, fall back to
 * selecting a hidden textarea and using the copy command.
 */
export async function copyToClipboard(text: string): Promise<boolean> {
    if (window.isSecureContext && navigator.clipboard) {
        try {
            await navigator.clipboard.writeText(text);

            return true;
        } catch {
            // Permission denied or document not focused: try the fallback.
        }
    }

    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();

    try {
        return document.execCommand('copy');
    } catch {
        return false;
    } finally {
        textarea.remove();
    }
}
