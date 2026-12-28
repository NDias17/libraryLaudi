@props([
    'url',
    'color' => 'primary',
    'align' => 'left',
])
<table class="action" align="{{ $align }}" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width: 100%; margin: 0 0 16px; padding: 0; text-align: {{ $align }};">
    <tr>
        <td align="{{ $align }}">
            <table border="0" cellpadding="0" cellspacing="0" role="presentation">
                <tr>
                    <td>
                        <a href="{{ $url }}" class="button button-primary" target="_blank" rel="noopener" style="display: inline-block; min-height: 48px; line-height: 48px; padding: 0 22px; border-radius: 999px; background-color: #C2185B; color: #FFFFFF; font-family: 'Instrument Sans', Arial, Helvetica, sans-serif; font-size: 14px; font-weight: 700; text-decoration: none; text-align: center;">{!! $slot !!}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
