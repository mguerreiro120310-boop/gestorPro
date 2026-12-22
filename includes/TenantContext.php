<?php

declare(strict_types=1);

namespace App\Core;

final class TenantContext
{
    private static ?array $store = null;
    private static ?array $user = null;
    private static ?string $memberRole = null;

    public static function setStore(?array $store): void
    {
        self::$store = $store;
    }

    public static function store(): ?array
    {
        return self::$store;
    }

    public static function storeId(): int
    {
        if (self::$store === null || empty(self::$store['id'])) {
            throw new \RuntimeException('Nenhum tenant (loja) ativo no contexto da requisição.');
        }
        return (int) self::$store['id'];
    }

    public static function setAuth(?array $user, ?string $role = null): void
    {
        self::$user = $user;
        self::$memberRole = $role;
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    public static function userId(): ?int
    {
        return self::$user !== null ? (int) self::$user['id'] : null;
    }

    public static function memberRole(): ?string
    {
        return self::$memberRole;
    }

    public static function reset(): void
    {
        self::$store = null;
        self::$user = null;
        self::$memberRole = null;
    }
}
