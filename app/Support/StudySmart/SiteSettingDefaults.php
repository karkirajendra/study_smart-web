<?php

declare(strict_types=1);

namespace App\Support\StudySmart;

/**
 * Site settings the administrator can edit in the StudySmart admin, grouped into sections.
 *
 * Types: text, textarea, list (one item per line), url, email, color (hex), image (uploaded URL), bool ("1" or "0").
 * Each setting is used somewhere: the public pages, the page head, the footer, or the emails. The seeder only adds
 * missing keys, so values an administrator has already changed are kept.
 */
final class SiteSettingDefaults
{
    /** Section order and titles in the admin. */
    public const SECTIONS = [
        'general' => ['title' => 'General', 'icon' => 'ri-global-line', 'hint' => 'The name people see, and whether the site is open.'],
        'branding' => ['title' => 'Logo and colours', 'icon' => 'ri-palette-line', 'hint' => 'Logos, favicon and the colours used across the site and emails.'],
        'landing' => ['title' => 'Home page', 'icon' => 'ri-home-smile-line', 'hint' => 'Headline, features, steps and what appears on the landing page.'],
        'contact' => ['title' => 'Contact details', 'icon' => 'ri-phone-line', 'hint' => 'Shown in the footer and on the contact page.'],
        'social' => ['title' => 'Social links', 'icon' => 'ri-share-line', 'hint' => 'Leave a link empty to hide that icon.'],
        'footer' => ['title' => 'Footer', 'icon' => 'ri-layout-bottom-line', 'hint' => 'The text and links at the bottom of every public page.'],
        'email' => ['title' => 'Emails', 'icon' => 'ri-mail-line', 'hint' => 'Who emails come from, and the footer of every email.'],
        'seo' => ['title' => 'Search and sharing', 'icon' => 'ri-search-eye-line', 'hint' => 'What search engines and social media show for the site.'],
    ];

    /** @return array<string, array{group: string, label: string, type: string, value: string, help?: string}> */
    public static function all(): array
    {
        return [
            // General
            'site.name' => ['group' => 'general', 'label' => 'Site name', 'type' => 'text', 'value' => 'StudySmart'],
            'site.tagline' => ['group' => 'general', 'label' => 'Tagline', 'type' => 'text', 'value' => 'Plan, practise and revise with an adaptive study plan.'],
            'site.maintenance_mode' => ['group' => 'general', 'label' => 'Maintenance mode (public pages show a notice; staff can still sign in)', 'type' => 'bool', 'value' => '0'],
            'site.maintenance_message' => ['group' => 'general', 'label' => 'Maintenance message', 'type' => 'textarea', 'value' => 'We are updating StudySmart. We will be back shortly.'],

            // Logo and colours
            'brand.logo' => ['group' => 'branding', 'label' => 'Logo (shown in the header)', 'type' => 'image', 'value' => '', 'help' => 'Leave empty to use the StudySmart logo. A wide PNG or SVG works best.'],
            'brand.email_logo' => ['group' => 'branding', 'label' => 'Logo for emails (PNG, about 360 px wide)', 'type' => 'image', 'value' => '', 'help' => 'Email programs do not show SVG files. Leave empty to use the built-in logo.'],
            'brand.favicon' => ['group' => 'branding', 'label' => 'Browser icon (favicon, PNG or SVG)', 'type' => 'image', 'value' => ''],
            'brand.primary_color' => ['group' => 'branding', 'label' => 'Primary colour (buttons and links)', 'type' => 'color', 'value' => '#2563eb'],
            'brand.accent_color' => ['group' => 'branding', 'label' => 'Accent colour (highlights)', 'type' => 'color', 'value' => '#0f766e'],

            // Home page
            'home.hero_title' => ['group' => 'landing', 'label' => 'Headline', 'type' => 'text', 'value' => 'Study the right topic at the right time'],
            'home.hero_subtitle' => ['group' => 'landing', 'label' => 'Subheading', 'type' => 'textarea', 'value' => 'StudySmart turns your available time, deadlines and weak topics into a daily plan, then adapts it after every quiz and review.'],
            'home.cta_label' => ['group' => 'landing', 'label' => 'Main button label', 'type' => 'text', 'value' => 'Create your free account'],
            'home.features' => ['group' => 'landing', 'label' => 'Features (one per line: Title | description)', 'type' => 'list', 'value' => implode("\n", [
                'Daily plan that fits your time | Set your availability once; the plan respects it and explains every item.',
                'Prerequisite-aware learning path | Topics unlock only after their foundations are mastered.',
                'Quizzes that update mastery | Scores are weighted towards recent results so progress shows quickly.',
                'Spaced flashcards | Cards come back just before you would forget them.',
            ])],
            'home.steps' => ['group' => 'landing', 'label' => 'How it works (one step per line: Title | description)', 'type' => 'list', 'value' => implode("\n", [
                'Tell us your time | Add the days and hours you can study, and your deadlines.',
                'Get your plan | Each day you get a plan with the reason for every item.',
                'Practise and review | Short quizzes and flashcards update what you know.',
            ])],
            'home.show_steps' => ['group' => 'landing', 'label' => 'Show the "How it works" section', 'type' => 'bool', 'value' => '1'],
            'home.show_testimonials' => ['group' => 'landing', 'label' => 'Show testimonials', 'type' => 'bool', 'value' => '1'],
            'home.show_faq_teaser' => ['group' => 'landing', 'label' => 'Show the FAQ link box', 'type' => 'bool', 'value' => '1'],

            // Contact
            'site.contact_email' => ['group' => 'contact', 'label' => 'Contact email', 'type' => 'email', 'value' => 'hello@example.com'],
            'contact.phone' => ['group' => 'contact', 'label' => 'Phone', 'type' => 'text', 'value' => ''],
            'contact.address' => ['group' => 'contact', 'label' => 'Postal address', 'type' => 'textarea', 'value' => ''],
            'contact.support_hours' => ['group' => 'contact', 'label' => 'Support hours', 'type' => 'text', 'value' => 'Sunday to Friday, 9:00 to 17:00'],
            'contact.map_url' => ['group' => 'contact', 'label' => 'Map link', 'type' => 'url', 'value' => ''],

            // Social
            'social.facebook' => ['group' => 'social', 'label' => 'Facebook', 'type' => 'url', 'value' => ''],
            'social.instagram' => ['group' => 'social', 'label' => 'Instagram', 'type' => 'url', 'value' => ''],
            'social.x' => ['group' => 'social', 'label' => 'X (Twitter)', 'type' => 'url', 'value' => ''],
            'social.linkedin' => ['group' => 'social', 'label' => 'LinkedIn', 'type' => 'url', 'value' => ''],
            'social.youtube' => ['group' => 'social', 'label' => 'YouTube', 'type' => 'url', 'value' => ''],

            // Footer
            'site.footer_text' => ['group' => 'footer', 'label' => 'Footer text', 'type' => 'textarea', 'value' => 'StudySmart is an academic planning tool. It does not guarantee grades.'],
            'footer.copyright' => ['group' => 'footer', 'label' => 'Copyright line (leave empty for "© year site name")', 'type' => 'text', 'value' => ''],
            'footer.show_contact' => ['group' => 'footer', 'label' => 'Show contact details in the footer', 'type' => 'bool', 'value' => '1'],
            'footer.links' => ['group' => 'footer', 'label' => 'Footer links (one per line: Label | URL)', 'type' => 'list', 'value' => implode("\n", [
                'FAQs | /faq',
                'Contact us | /contact',
            ])],

            // Emails
            'email.from_name' => ['group' => 'email', 'label' => 'Sender name', 'type' => 'text', 'value' => 'StudySmart'],
            'email.reply_to' => ['group' => 'email', 'label' => 'Reply-to address', 'type' => 'email', 'value' => ''],
            'email.signature' => ['group' => 'email', 'label' => 'Signature (end of every email)', 'type' => 'textarea', 'value' => 'The StudySmart team'],
            'email.footer_note' => ['group' => 'email', 'label' => 'Footer note', 'type' => 'textarea', 'value' => 'You are receiving this because you have a StudySmart account.'],
            'email.show_social' => ['group' => 'email', 'label' => 'Show social links in emails', 'type' => 'bool', 'value' => '0'],

            // Search and sharing
            'seo.title' => ['group' => 'seo', 'label' => 'Page title suffix (shown after each page title)', 'type' => 'text', 'value' => 'StudySmart'],
            'seo.description' => ['group' => 'seo', 'label' => 'Meta description', 'type' => 'textarea', 'value' => 'An adaptive study planner for university students: daily plans, mastery tracking and spaced revision.'],
            'seo.keywords' => ['group' => 'seo', 'label' => 'Keywords (comma separated)', 'type' => 'text', 'value' => 'study planner, revision, flashcards, university'],
            'seo.og_image' => ['group' => 'seo', 'label' => 'Image for social sharing (about 1200 × 630 px)', 'type' => 'image', 'value' => ''],
            'seo.allow_indexing' => ['group' => 'seo', 'label' => 'Allow search engines to index the public pages', 'type' => 'bool', 'value' => '1'],
        ];
    }
}
