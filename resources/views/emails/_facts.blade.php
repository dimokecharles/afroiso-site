{{-- A short list of details, such as a reference and an amount. Rows with no value are left out. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 4px 0 20px; background: #F3F5F9; border-left: 4px solid #0F1E45;">
    @foreach (array_filter($facts, fn ($value) => $value !== null && $value !== '') as $label => $value)
        <tr>
            <td style="padding: 9px 12px 9px 16px; font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #4A5568; white-space: nowrap; vertical-align: top;">{{ $label }}</td>
            <td style="padding: 9px 16px 9px 0; font-family: Arial, Helvetica, sans-serif; font-size: 15px; font-weight: bold; color: #0F1E45; width: 100%;">{{ $value }}</td>
        </tr>
    @endforeach
</table>
