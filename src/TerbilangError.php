<?php

declare(strict_types=1);

namespace IndoTerbilang;

use InvalidArgumentException;

/**
 * Exception terstruktur yang dilempar ketika input atau opsi tidak valid.
 */
final class TerbilangError extends InvalidArgumentException
{
    public const CODE_INVALID_INPUT = 'INVALID_INPUT';
    public const CODE_NON_FINITE_NUMBER = 'NON_FINITE_NUMBER';
    public const CODE_OUT_OF_RANGE = 'OUT_OF_RANGE';

    public readonly string $errorCode;

    public function __construct(string $errorCode, string $message)
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public static function assertMaxDigits(string $integerStr): void
    {
        if (strlen($integerStr) > Constants::MAX_INTEGER_DIGITS) {
            throw new self(
                self::CODE_OUT_OF_RANGE,
                'Melebihi batas ' . Constants::MAX_INTEGER_DIGITS . ' digit.'
            );
        }
    }
}
