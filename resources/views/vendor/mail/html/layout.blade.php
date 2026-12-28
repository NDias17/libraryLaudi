<!DOCTYPE html>
<html lang="pt-PT">
<head>
<meta charset="utf-8">
<title>Laudi Maison</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
    @media only screen and (max-width: 600px) {
        .laudi-shell { padding: 16px 12px !important; }
        .laudi-card { width: 100% !important; }
        .laudi-body, .laudi-header, .laudi-footer { padding-left: 20px !important; padding-right: 20px !important; }
    }
</style>
{!! $head ?? '' !!}
</head>
<body style="margin: 0; padding: 0; width: 100%; background-color: #F6F2F5; color: #2E0F33; font-family: 'Instrument Sans', Arial, Helvetica, sans-serif; font-size: 16px; line-height: 1.5; -webkit-text-size-adjust: none;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; margin: 0; padding: 0; background-color: #F6F2F5;">
    <tr>
        <td align="center" class="laudi-shell" style="padding: 24px 16px;">
            <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" class="laudi-card" style="width: 560px; max-width: 100%; margin: 0 auto; background-color: #FFFFFF; border-radius: 20px; overflow: hidden;">
                <tr>
                    <td class="laudi-header" style="padding: 18px 24px; background-color: #FFE4EC;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="vertical-align: middle; padding-right: 10px;">
                                    <svg width="30" height="30" viewBox="0 0 40 40" aria-hidden="true" style="display: block;">
                                        <path d="M8 0h20l12 12v20a8 8 0 01-8 8H8a8 8 0 01-8-8V8a8 8 0 018-8z" fill="#C2185B"></path>
                                        <path d="M28 0l12 12H32a4 4 0 01-4-4z" fill="#FF9A62"></path>
                                        <path d="M9 12v17h8M20 29V14l5.5 8 5.5-8v15" fill="none" stroke="#FFFFFF" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"></path>
                                    </svg>
                                </td>
                                <td style="vertical-align: middle; color: #2E0F33; font-family: 'Bricolage Grotesque', Arial, Helvetica, sans-serif; font-size: 18px; font-weight: 700; line-height: 1.2; letter-spacing: -0.01em;">
                                    Laudi Maison
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="laudi-body" style="padding: 24px; color: #2E0F33; font-family: 'Instrument Sans', Arial, Helvetica, sans-serif; font-size: 16px; line-height: 1.5;">
                        {!! Illuminate\Mail\Markdown::parse($slot) !!}
                    </td>
                </tr>
                <tr>
                    <td class="laudi-footer" style="padding: 16px 24px; border-top: 1px solid #E7E0E6; color: #6B4A6E; font-family: 'Instrument Sans', Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.5;">
                        © {{ date('Y') }} Laudi Maison. Todos os direitos reservados.
                        @if (filled(config('mail.reply_to.address')))
                            <br>Suporte: <a href="mailto:{{ config('mail.reply_to.address') }}" style="color: #C2185B;">{{ config('mail.reply_to.address') }}</a>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
