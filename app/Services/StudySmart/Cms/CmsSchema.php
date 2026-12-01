<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Cms;

use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Reads config/studysmart_cms.php and turns it into validation rules and column/data splits.
 */
final class CmsSchema
{
    /** @return array<string, array<string, mixed>> */
    public static function types(): array
    {
        return config('studysmart_cms.types', []);
    }

    /** @return array<string, mixed> */
    public static function type(string $type): array
    {
        $definition = self::types()[$type] ?? null;
        if ($definition === null) {
            throw new InvalidArgumentException("Unknown content type [{$type}].");
        }

        return $definition;
    }

    public static function has(string $type): bool
    {
        return isset(self::types()[$type]);
    }

    /**
     * Validation rules for every field of a type. Uploads are validated separately by the controller.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(string $type, bool $partial = false): array
    {
        $rules = [];
        foreach (self::type($type)['fields'] as $field) {
            $required = (bool) ($field['required'] ?? false);
            $presence = match (true) {
                $required && $partial => ['sometimes', 'required'],
                $required => ['required'],
                $partial => ['sometimes', 'nullable'],
                default => ['nullable'],
            };

            $rules[$field['key']] = array_merge($presence, match ($field['type']) {
                'text' => ['string', 'max:255'],
                'textarea' => ['string', 'max:20000'],
                'url' => ['string', 'max:500', 'url'],
                'image', 'file' => ['string', 'max:500'],
                'number' => ['integer', 'min:0'],
                'bool' => ['boolean'],
                'date', 'datetime' => ['date'],
                'select' => [Rule::in($field['options'] ?? [])],
                default => ['string'],
            });
        }

        if (self::type($type)['slugged'] ?? false) {
            $rules['slug'] = ['sometimes', 'nullable', 'string', 'max:190', 'alpha_dash'];
        }

        return $rules;
    }

    /**
     * Split validated input into column attributes and the JSON data column.
     * Laravel returns dotted rules (data.category) nested under "data", so both shapes are accepted.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function split(array $validated): array
    {
        $columns = [];
        $data = [];
        foreach ($validated as $key => $value) {
            if ($key === 'data' && is_array($value)) {
                $data = array_merge($data, $value);
            } elseif (str_starts_with((string) $key, 'data.')) {
                $data[substr((string) $key, 5)] = $value;
            } else {
                $columns[$key] = $value;
            }
        }
        if ($data !== []) {
            $columns['data'] = $data;
        }

        return $columns;
    }
}
