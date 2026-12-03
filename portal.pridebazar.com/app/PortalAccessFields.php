<?php

declare(strict_types=1);

namespace App;

/**
 * Admin merchant-portal permission flags (users table).
 */
final class PortalAccessFields
{
  public const KEYS = [
        'portal_access_api',
        'portal_access_developer',
        'portal_access_refunds',
        'portal_access_checkout_visitor',
    ];

    /**
     * @return array<string, int>
     */
    public static function defaults(): array
    {
        return [
            'portal_access_api'              => 1,
            'portal_access_developer'        => 1,
            'portal_access_refunds'          => 1,
            'portal_access_checkout_visitor' => 0,
        ];
    }

    /**
     * Whether a checkbox should render checked (edit/create form or view).
     */
    public static function isChecked(array $row, string $key): bool
    {
        if (!array_key_exists($key, $row)) {
            return (self::defaults()[$key] ?? 0) === 1;
        }

        $value = $row[$key];
        if (is_array($value)) {
            return in_array('1', $value, true) || in_array(1, $value, true);
        }

        return (int)$value === 1;
    }

    /**
     * Parse POST / request body (explicit hidden 0 + checkbox 1 supported).
     *
     * @return array<string, int>
     */
    public static function fromPost(array $data): array
    {
        $out = [];
        foreach (self::defaults() as $key => $_default) {
            $out[$key] = self::isChecked($data, $key) ? 1 : 0;
        }

        return $out;
    }
}