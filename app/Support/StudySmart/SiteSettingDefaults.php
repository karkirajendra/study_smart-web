<?php

declare(strict_types=1);

namespace App\Support\StudySmart;

/** Default site settings. Administrators edit them in the StudySmart admin; these are written on first seed. */
final class SiteSettingDefaults
{
    /** @return array<string, array{group: string, label: string, type: string, value: string}> */
    public static function all(): array
    {
        return [
            'site.name' => ['group' => 'general', 'label' => 'Site name', 'type' => 'text', 'value' => 'StudySmart'],
            'site.tagline' => ['group' => 'general', 'label' => 'Tagline', 'type' => 'text', 'value' => 'Plan, practise and revise with an adaptive study plan.'],
            'site.contact_email' => ['group' => 'general', 'label' => 'Contact email', 'type' => 'text', 'value' => 'hello@example.com'],
            'site.footer_text' => ['group' => 'general', 'label' => 'Footer text', 'type' => 'text', 'value' => 'StudySmart is an academic planning tool. It does not guarantee grades.'],
            'home.hero_title' => ['group' => 'landing', 'label' => 'Landing page headline', 'type' => 'text', 'value' => 'Study the right topic at the right time'],
            'home.hero_subtitle' => ['group' => 'landing', 'label' => 'Landing page subheading', 'type' => 'textarea', 'value' => 'StudySmart turns your available time, deadlines and weak topics into a daily plan, then adapts it after every quiz and review.'],
            'home.cta_label' => ['group' => 'landing', 'label' => 'Main button label', 'type' => 'text', 'value' => 'Create your free account'],
            'home.features' => ['group' => 'landing', 'label' => 'Features (one per line: Title | description)', 'type' => 'list', 'value' => implode("\n", [
                'Daily plan that fits your time | Set your availability once; the plan respects it and explains every item.',
                'Prerequisite-aware learning path | Topics unlock only after their foundations are mastered.',
                'Quizzes that update mastery | Scores are weighted towards recent results so progress shows quickly.',
                'Spaced flashcards | Cards come back just before you would forget them.',
            ])],
            'seo.description' => ['group' => 'seo', 'label' => 'Meta description', 'type' => 'textarea', 'value' => 'An adaptive study planner for university students: daily plans, mastery tracking and spaced revision.'],
        ];
    }
}
