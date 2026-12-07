<?php

namespace Core\Users\Services;

class VerificationCode
{
    public static function matches(mixed $expected, mixed $provided): bool
    {
        if ($expected === null || $expected === '' || ! is_scalar($expected) || ! is_scalar($provided)) {
            return false;
        }

        return hash_equals((string) $expected, (string) $provided);
    }
}
