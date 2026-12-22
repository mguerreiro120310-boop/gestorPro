<?php

declare(strict_types=1);

namespace App\Helpers;

use InvalidArgumentException;

/**
 * Centraliza limites de caracteres, dígitos e intervalos numéricos (frontend + backend).
 */
final class Validator
{
    public const NAME_MIN = 3;
    public const NAME_MAX = 120;

    public const COMPANY_MIN = 2;
    public const COMPANY_MAX = 100;

    public const EMAIL_MAX = 150;

    public const PHONE_DIGITS_MIN = 10;
    public const PHONE_DIGITS_MAX = 13;
    public const PHONE_TEXT_MAX = 15; // (11) 98765-4321

    public const PASSWORD_MIN = 8;
    public const PASSWORD_MAX = 72; // Limite seguro do bcrypt (72 bytes)

    public const PRODUCT_NAME_MIN = 2;
    public const PRODUCT_NAME_MAX = 140;
    public const PRODUCT_DESC_MAX = 4000;
    public const SKU_MAX = 40;
    public const BARCODE_MIN = 8;
    public const BARCODE_MAX = 14;

    public const PRICE_MIN = 0.01;
    public const PRICE_MAX = 999999.99;
    public const STOCK_MAX = 999999;
    public const CART_QTY_MAX = 999;
    public const WEIGHT_MAX = 500.0;
    public const DIMENSION_MAX = 300.0;

    public const CATEGORY_NAME_MIN = 2;
    public const CATEGORY_NAME_MAX = 80;
    public const CATEGORY_DESC_MAX = 300;
    public const SORT_ORDER_MIN = -999;
    public const SORT_ORDER_MAX = 9999;

    public const INVENTORY_REASON_MIN = 3;
    public const INVENTORY_REASON_MAX = 200;

    public const COUPON_CODE_MIN = 3;
    public const COUPON_CODE_MAX = 25;
    public const COUPON_MAX_USES = 100000;

    public const CEP_TEXT_MAX = 9; // 00000-000
    public const STREET_MAX = 140;
    public const NUMBER_MAX = 15;
    public const COMPLEMENT_MAX = 80;
    public const NEIGHBORHOOD_MAX = 80;
    public const CITY_MAX = 80;
    public const NOTES_MAX = 300;

    public const BANNER_TITLE_MAX = 100;
    public const BANNER_SUBTITLE_MAX = 220;
    public const BANNER_CTA_MAX = 35;
    public const STORE_DESC_MAX = 500;
    public const INSTAGRAM_MAX = 40;
    public const ADDRESS_MAX = 200;

    public const SUBDOMAIN_MIN = 3;
    public const SUBDOMAIN_MAX = 40;
    public const DOMAIN_MAX = 190;

    public const VALID_UFS = [
        'AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG',
        'PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO',
    ];

    public static function stringLength(string $value, string $label, int $min, int $max, bool $required = true): string
    {
        $clean = trim($value);
        if ($clean === '') {
            if ($required) {
                throw new InvalidArgumentException("O campo {$label} é obrigatório.");
            }
            return '';
        }
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < $min) {
            throw new InvalidArgumentException("O campo {$label} deve ter no mínimo {$min} caracteres.");
        }
        if ($len > $max) {
            throw new InvalidArgumentException("O campo {$label} deve ter no máximo {$max} caracteres.");
        }
        return $clean;
    }

    public static function email(string $value, string $label = 'e-mail'): string
    {
        $clean = mb_strtolower(trim($value), 'UTF-8');
        if ($clean === '' || mb_strlen($clean, 'UTF-8') > self::EMAIL_MAX || !filter_var($clean, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Informe um {$label} válido (máximo " . self::EMAIL_MAX . " caracteres).");
        }
        return $clean;
    }

    public static function phone(?string $value, bool $required = false, string $label = 'telefone'): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            if ($required) {
                throw new InvalidArgumentException("Informe um {$label} válido com DDD.");
            }
            return null;
        }
        // Permite apenas dígitos, espaços, parênteses, hífen e +
        if (!preg_match('/^[0-9()\-\s+]+$/', $raw)) {
            throw new InvalidArgumentException("O {$label} deve conter apenas números.");
        }
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        $len = strlen($digits);
        if ($len < self::PHONE_DIGITS_MIN || $len > self::PHONE_DIGITS_MAX) {
            throw new InvalidArgumentException("O {$label} deve ter entre " . self::PHONE_DIGITS_MIN . " e " . self::PHONE_DIGITS_MAX . " dígitos (incluindo DDD).");
        }
        // Formata padrão BR (10 ou 11 dígitos)
        if ($len === 11) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7, 4));
        }
        if ($len === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6, 4));
        }
        return $digits;
    }

    public static function password(string $password, ?string $confirm = null): string
    {
        $byteLen = strlen($password);
        $charLen = mb_strlen($password, 'UTF-8');
        if ($charLen < self::PASSWORD_MIN) {
            throw new InvalidArgumentException('A senha deve ter no mínimo ' . self::PASSWORD_MIN . ' caracteres.');
        }
        if ($byteLen > self::PASSWORD_MAX || $charLen > self::PASSWORD_MAX) {
            throw new InvalidArgumentException('A senha deve ter no máximo ' . self::PASSWORD_MAX . ' caracteres.');
        }
        if ($confirm !== null && $password !== $confirm) {
            throw new InvalidArgumentException('As senhas digitadas não conferem.');
        }
        return $password;
    }

    public static function decimal(mixed $value, string $label, float $min, float $max, bool $required = true): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            if ($required) {
                throw new InvalidArgumentException("Informe o campo {$label}.");
            }
            return null;
        }
        $normalized = str_replace(',', '.', trim((string) $value));
        if (!is_numeric($normalized)) {
            throw new InvalidArgumentException("O campo {$label} deve ser um número válido.");
        }
        $num = round((float) $normalized, 3);
        if ($num < $min || $num > $max) {
            throw new InvalidArgumentException(sprintf(
                'O campo %s deve estar entre %s e %s.',
                $label,
                number_format($min, 2, ',', '.'),
                number_format($max, 2, ',', '.')
            ));
        }
        return $num;
    }

    public static function integer(mixed $value, string $label, int $min, int $max, bool $required = true): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            if ($required) {
                throw new InvalidArgumentException("Informe o campo {$label}.");
            }
            return null;
        }
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException("O campo {$label} deve ser um número inteiro.");
        }
        $num = (int) $value;
        if ($num < $min || $num > $max) {
            throw new InvalidArgumentException("O campo {$label} deve estar entre {$min} e {$max}.");
        }
        return $num;
    }

    public static function cep(string $value, bool $required = true): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if ($digits === '') {
            if ($required) {
                throw new InvalidArgumentException('Informe um CEP válido com 8 dígitos.');
            }
            return '';
        }
        if (strlen($digits) !== 8) {
            throw new InvalidArgumentException('O CEP deve conter exatamente 8 números (ex.: 01310-100).');
        }
        return substr($digits, 0, 5) . '-' . substr($digits, 5, 3);
    }

    public static function uf(string $value, bool $required = true): string
    {
        $uf = strtoupper(trim($value));
        if ($uf === '') {
            if ($required) {
                throw new InvalidArgumentException('Selecione o estado (UF).');
            }
            return '';
        }
        if (!in_array($uf, self::VALID_UFS, true)) {
            throw new InvalidArgumentException('Informe uma UF brasileira válida (ex.: SP, RJ, MG).');
        }
        return $uf;
    }
}
