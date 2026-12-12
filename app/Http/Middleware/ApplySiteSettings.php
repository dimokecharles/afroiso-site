<?php

namespace App\Http\Middleware;

use App\Support\SiteText;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the contact details and social links that staff set under "Website text" in the admin panel,
 * so every page, email and link that reads them from the config shows the saved wording.
 */
class ApplySiteSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        $phone = trim(SiteText::get('contact.phone'));
        if ($phone !== '') {
            $digits = preg_replace('/\D+/', '', $phone);
            config(['afroiso.phone' => $phone]);
            if ($digits !== '') {
                config(['afroiso.phone_link' => (str_starts_with($phone, '+') ? '+' : '').$digits]);
            }
        }

        $email = trim(SiteText::get('contact.email'));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            config(['afroiso.email' => $email]);
        }

        $address = trim(SiteText::get('contact.address'));
        if ($address !== '') {
            config(['afroiso.address' => $address]);
        }

        $whatsapp = preg_replace('/\D+/', '', SiteText::get('contact.whatsapp'));
        if ($whatsapp !== '') {
            config(['afroiso.whatsapp_number' => $whatsapp]);
        }

        foreach (array_keys(config('afroiso.social', [])) as $network) {
            $link = trim(SiteText::get('social.'.$network));
            if ($link !== '') {
                config(['afroiso.social.'.$network => $link]);
            }
        }

        return $next($request);
    }
}
