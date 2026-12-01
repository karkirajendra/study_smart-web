<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Mail;

use App\Models\StudySmart\SiteSetting;
use Illuminate\Support\Facades\URL;

/**
 * Wraps a rendered email body in the StudySmart email design: logo header, brand colour, signature and footer.
 * Every value comes from the site settings, so the administrator can change the design without code changes.
 */
final class EmailLayout
{
    /** The built-in logo, used when no email logo is set. */
    public const DEFAULT_LOGO = '/images/studysmart-email-logo.png';

    /** Icon badge per email, chosen by template key. Files are in public/images/email. */
    private const ICONS = [
        'auth.verify_email' => 'mail',
        'auth.password_reset' => 'key',
        'auth.password_changed' => 'shield',
        'auth.mfa_enabled' => 'shield',
        'auth.mfa_disabled' => 'alert',
        'auth.account_locked' => 'lock',
        'auth.account_deleted' => 'user',
        'auth.staff_invited' => 'user',
        'plan.ready' => 'calendar',
    ];

    public static function wrap(string $body, string $subject, ?string $templateKey = null): string
    {
        $primary = self::colour(SiteSetting::get('brand.primary_color', '#2563eb'));
        $body = self::styleBody($body, $primary);

        $social = [];
        if (SiteSetting::get('email.show_social', '0') === '1') {
            foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'] as $key => $label) {
                $url = SiteSetting::get('social.'.$key);
                if ($url !== '') {
                    $social[$label] = $url;
                }
            }
        }

        $logo = SiteSetting::get('brand.email_logo') ?: SiteSetting::get('brand.logo') ?: self::DEFAULT_LOGO;

        $icon = self::ICONS[$templateKey ?? ''] ?? 'bell';

        return view('emails.studysmart', [
            'icon' => URL::to('/images/email/icon-'.$icon.'.png'),
            'subject' => $subject,
            'preheader' => self::preheader($body),
            'body' => $body,
            'primary' => $primary,
            'logo' => self::absolute($logo),
            'siteName' => SiteSetting::get('site.name', 'StudySmart'),
            'tagline' => SiteSetting::get('site.tagline'),
            'signature' => SiteSetting::get('email.signature'),
            'footerNote' => SiteSetting::get('email.footer_note'),
            'contactEmail' => SiteSetting::get('site.contact_email'),
            'contactPhone' => SiteSetting::get('contact.phone'),
            'social' => $social,
            'year' => now()->format('Y'),
        ])->render();
    }

    /**
     * Paragraphs that contain only a link become buttons; headings and other links are styled as text.
     * Only the administrator's own template text reaches this method, and placeholder values are already escaped.
     */
    public static function styleBody(string $html, string $primary): string
    {
        $button = fn (string $href, string $label) => '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px;"><tr><td style="background-color:'.$primary.';background-image:linear-gradient(120deg,'.$primary.',#7c3aed);border-radius:14px;">'
            .'<a href="'.$href.'" style="display:inline-block;padding:15px 30px;color:#ffffff;text-decoration:none;font-weight:700;font-size:16px;letter-spacing:0.01em;">'.$label.' &rarr;</a></td></tr></table>';

        $html = preg_replace_callback(
            '#<p>\s*<a\s+href="([^"]+)"[^>]*>(.*?)</a>\s*</p>#is',
            fn (array $m) => $button($m[1], $m[2]),
            $html,
        ) ?? $html;

        $html = preg_replace('#<p>(?!\s*<table)#i', '<p style="margin:0 0 16px;">', $html) ?? $html;
        $html = preg_replace('#<h1>#i', '<h1 style="margin:0 0 16px;font-size:24px;line-height:1.3;color:#0f172a;">', $html) ?? $html;
        $html = preg_replace('#<h2>#i', '<h2 style="margin:0 0 12px;font-size:19px;line-height:1.35;color:#0f172a;">', $html) ?? $html;
        $html = preg_replace('#<a\s+href="([^"]+)"(?![^>]*style=)#i', '<a href="$1" style="color:'.$primary.';font-weight:600;">', $html) ?? $html;

        return $html;
    }

    private static function preheader(string $html): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');

        return mb_substr($text, 0, 110);
    }

    private static function colour(string $value): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : '#2563eb';
    }

    /** Email clients need absolute addresses for images. Uploaded files already are; built-in paths are made absolute. */
    private static function absolute(string $url): string
    {
        return str_starts_with($url, 'http') ? $url : URL::to($url);
    }
}
