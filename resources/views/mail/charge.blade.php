<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Charge: :description', ['description' => $descricao]) }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F8FAFC; color: #0F172A; font-family: Arial, Helvetica, sans-serif; font-size: 16px; line-height: 24px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #F8FAFC;">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px;">
                    <tr>
                        <td style="padding: 32px;">
                            <p style="margin: 0 0 16px;">Olá, {{ $nome }}.</p>
                            <p style="margin: 0 0 24px;">Você tem uma cobrança:</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 0 0 24px; background-color: #F1F5F9; border-radius: 8px;">
                                <tr>
                                    <td style="padding: 16px 20px;">
                                        <p style="margin: 0 0 4px; color: #475569; font-size: 12px; line-height: 16px;">Descrição</p>
                                        <p style="margin: 0 0 16px; font-weight: bold;">{{ $descricao }}</p>
                                        <p style="margin: 0 0 4px; color: #475569; font-size: 12px; line-height: 16px;">Valor</p>
                                        <p style="margin: 0 0 16px; font-weight: bold;">{{ $valor }}</p>
                                        <p style="margin: 0 0 4px; color: #475569; font-size: 12px; line-height: 16px;">Vencimento</p>
                                        <p style="margin: 0; font-weight: bold;">{{ $vencimento }}</p>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 24px;">Os dados para pagamento com Pix estão na página da cobrança.</p>

                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-radius: 8px; background-color: #0F766E;">
                                        <a href="{{ $url }}" style="display: inline-block; padding: 12px 24px; color: #FFFFFF; font-weight: bold; text-decoration: none;">Acessar cobrança</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
