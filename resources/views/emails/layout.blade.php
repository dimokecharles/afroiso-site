{{-- The frame every email shares: logo band, orange line, white body, navy footer. Built with tables and inline styles because email programs ignore most modern CSS. --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ config('afroiso.name') }}</title>
    <style>
        body { margin: 0; padding: 0; background: #F3F5F9; }
        .mail-body p { margin: 0 0 16px; }
        .mail-body a { color: #B84A00; }
        @media (max-width: 620px) {
            .mail-pad { padding-left: 20px !important; padding-right: 20px !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background: #F3F5F9;">
    @hasSection('preview')
        <div style="display: none; max-height: 0; overflow: hidden; opacity: 0; color: #F3F5F9;">@yield('preview')</div>
    @endif
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #F3F5F9;">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background: #FFFFFF; border: 1px solid #D9DEE8;">
                    <tr>
                        <td class="mail-pad" style="background: #0A1530; padding: 20px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="background: #FFFFFF; padding: 8px 14px; border-radius: 14px 0 14px 0;">
                                        <a href="{{ url('/') }}" style="text-decoration: none;"><img src="{{ asset('images/logo.jpg') }}" alt="{{ config('afroiso.name') }}" height="46" style="display: block; height: 46px; width: auto; border: 0; font-family: Arial, sans-serif; font-size: 16px; font-weight: bold; color: #0F1E45;"></a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr><td style="background: #F47216; height: 4px; line-height: 4px; font-size: 0;">&nbsp;</td></tr>
                    <tr>
                        <td class="mail-pad mail-body" style="padding: 34px 32px 22px; font-family: Arial, Helvetica, sans-serif; font-size: 16px; line-height: 1.55; color: #1B2333;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td class="mail-pad" style="background: #0F1E45; padding: 22px 32px; font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.6; color: #D5DCEC;">
                            @hasSection('staff')
                                <strong style="color: #FFFFFF;">{{ config('afroiso.name') }}</strong><br>
                                This is an automatic notice for AfroISO staff, sent by the website.
                            @else
                                <strong style="color: #FFFFFF;">{{ config('afroiso.name') }}</strong><br>
                                {{ config('afroiso.address') }}<br>
                                {{ config('afroiso.phone') }} &nbsp;|&nbsp; <a href="mailto:{{ config('afroiso.email') }}" style="color: #FF9A52; text-decoration: none;">{{ config('afroiso.email') }}</a> &nbsp;|&nbsp; <a href="{{ url('/') }}" style="color: #FF9A52; text-decoration: none;">{{ parse_url(url('/'), PHP_URL_HOST) }}</a>
                                @hasSection('footnote')
                                    <br><br>@yield('footnote')
                                @endif
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
