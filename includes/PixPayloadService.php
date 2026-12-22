<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Gera payload Pix Copia e Cola (BR Code / EMVCo QRCPS-MPM) oficial do Banco Central do Brasil com CRC-16/CCITT-FALSE.
 */
final class PixPayloadService
{
    public static function generate(
        string $pixKey,
        string $merchantName,
        string $merchantCity,
        float $amount,
        string $txid = '***'
    ): string {
        $pixKey = trim($pixKey);
        $name = self::sanitizeText($merchantName, 25) ?: 'LOJA GESTORPRO';
        $city = self::sanitizeText($merchantCity, 15) ?: 'SAO PAULO';
        $cleanTxid = preg_replace('/[^A-Za-z0-9]/', '', $txid) ?? '';
        $cleanTxid = $cleanTxid !== '' ? substr($cleanTxid, 0, 25) : '***';

        $merchantAccount = self::tlv('00', 'br.gov.bcb.pix')
            . self::tlv('01', $pixKey);

        $payload = self::tlv('00', '01')
            . self::tlv('26', $merchantAccount)
            . self::tlv('52', '0000')
            . self::tlv('53', '986');

        if ($amount > 0) {
            $payload .= self::tlv('54', number_format($amount, 2, '.', ''));
        }

        $payload .= self::tlv('58', 'BR')
            . self::tlv('59', $name)
            . self::tlv('60', $city)
            . self::tlv('62', self::tlv('05', $cleanTxid))
            . '6304';

        return $payload . self::crc16($payload);
    }

    private static function tlv(string $id, string $value): string
    {
        return $id . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }

    private static function sanitizeText(string $text, int $maxLen): string
    {
        $map = [
            'Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','Ä'=>'A','á'=>'A','à'=>'A','â'=>'A','ã'=>'A','ä'=>'A',
            'É'=>'E','È'=>'E','Ê'=>'E','Ë'=>'E','é'=>'E','è'=>'E','ê'=>'E','ë'=>'E',
            'Í'=>'I','Ì'=>'I','Î'=>'I','Ï'=>'I','í'=>'I','ì'=>'I','î'=>'I','ï'=>'I',
            'Ó'=>'O','Ò'=>'O','Ô'=>'O','Õ'=>'O','Ö'=>'O','ó'=>'O','ò'=>'O','ô'=>'O','õ'=>'O','ö'=>'O',
            'Ú'=>'U','Ù'=>'U','Û'=>'U','Ü'=>'U','ú'=>'U','ù'=>'U','û'=>'U','ü'=>'U',
            'Ç'=>'C','ç'=>'C','Ñ'=>'N','ñ'=>'N',
        ];
        $clean = strtr(trim($text), $map);
        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9 ]/', '', $clean));
        $clean = (string) preg_replace('/\s+/', ' ', $clean);
        return substr(trim($clean), 0, $maxLen);
    }

    private static function crc16(string $payload): string
    {
        $crc = 0xFFFF;
        $len = strlen($payload);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= (ord($payload[$i]) << 8);
            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }
        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
