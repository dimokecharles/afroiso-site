{{-- The main action of an email, as a button. The plain address follows for email programs that block buttons. --}}
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 6px 0 14px;">
    <tr>
        <td style="background: #F47216; border-radius: 14px 0 14px 0;">
            <a href="{{ $url }}" style="display: inline-block; padding: 13px 26px; font-family: Arial, Helvetica, sans-serif; font-size: 16px; font-weight: bold; color: #0A1530; text-decoration: none;">{{ $label }}</a>
        </td>
    </tr>
</table>
<p style="margin: 0 0 16px; font-size: 13px; line-height: 1.5; color: #4A5568;">If the button does not work, copy this address into your browser:<br><a href="{{ $url }}" style="color: #4A5568; word-break: break-all;">{{ $url }}</a></p>
