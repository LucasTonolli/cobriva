/**
 * Format a Brazilian mobile number in E.164 (+5511912345678) as (11) 91234-5678.
 * Other numbers are returned unchanged.
 */
export function formatPhone(phone: string): string {
    const match = /^\+55(\d{2})(\d{5})(\d{4})$/.exec(phone);

    return match ? `(${match[1]}) ${match[2]}-${match[3]}` : phone;
}

/**
 * Convert a number in E.164 to the area code and number expected by the input mask.
 */
export function toPhoneInput(phone: string | null | undefined): string {
    return (phone ?? '').replace(/^\+55/, '');
}
