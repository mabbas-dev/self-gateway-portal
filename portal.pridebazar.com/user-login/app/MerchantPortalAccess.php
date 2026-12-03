<?php

declare(strict_types=1);

namespace UserApp;

use PDO;

final class MerchantPortalAccess
{
    public const FEATURE_API = 'api';
    public const FEATURE_DEVELOPER = 'developer';
    public const FEATURE_REFUNDS = 'refunds';
    public const FEATURE_CHECKOUT_VISITOR = 'checkout_visitor';

    /**
     * @return array{api: bool, developer: bool, refunds: bool, checkout_visitor: bool}
     */
    public static function flagsFromUserRow(?array $user): array
    {
        if ($user === null) {
            return self::defaultFlags();
        }

        return [
            'api'              => \App\PortalAccessFields::isChecked($user, 'portal_access_api'),
            'developer'        => \App\PortalAccessFields::isChecked($user, 'portal_access_developer'),
            'refunds'          => \App\PortalAccessFields::isChecked($user, 'portal_access_refunds'),
            'checkout_visitor' => \App\PortalAccessFields::isChecked($user, 'portal_access_checkout_visitor'),
        ];
    }

    /**
     * @return array{api: bool, developer: bool, refunds: bool, checkout_visitor: bool}
     */
    public static function defaultFlags(): array
    {
        return [
            'api'              => true,
            'developer'        => true,
            'refunds'          => true,
            'checkout_visitor' => false,
        ];
    }

    /**
     * @param array{api?: bool, developer?: bool, refunds?: bool, checkout_visitor?: bool} $flags
     */
    public static function can(array $flags, string $feature): bool
    {
        return match ($feature) {
            self::FEATURE_API => (bool)($flags['api'] ?? true),
            self::FEATURE_DEVELOPER => (bool)($flags['developer'] ?? true),
            self::FEATURE_REFUNDS => (bool)($flags['refunds'] ?? true),
            self::FEATURE_CHECKOUT_VISITOR => (bool)($flags['checkout_visitor'] ?? false),
            default => false,
        };
    }

    /**
     * Cached per request from session or DB.
     *
     * @return array{api: bool, developer: bool, refunds: bool, checkout_visitor: bool}
     */
    public static function currentFlags(?int $userId = null): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $userId = $userId ?? (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $cache = self::defaultFlags();

            return $cache;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT portal_access_api, portal_access_developer, portal_access_refunds, portal_access_checkout_visitor
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $cache = self::flagsFromUserRow($row);
        $_SESSION['portal_access'] = $cache;

        return $cache;
    }

    /**
     * @param array{api: bool, developer: bool, refunds: bool, checkout_visitor: bool} $flags
     */
    public static function syncSession(array $flags): void
    {
        $_SESSION['portal_access'] = $flags;
    }

    /**
     * @param array<string, mixed> $post
     * @return array{portal_access_api: int, portal_access_developer: int, portal_access_refunds: int, portal_access_checkout_visitor: int}
     */
    public static function parseAdminForm(array $post): array
    {
        return \App\PortalAccessFields::fromPost($post);
    }
}