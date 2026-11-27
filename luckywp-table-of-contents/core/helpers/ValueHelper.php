<?php

namespace luckywp\tableOfContents\core\helpers;

use Exception;

use function function_exists;

class ValueHelper
{
    /**
     * Generates an unguessable random string for per-request tokens.
     *
     * @return string
     */
    public static function randomToken()
    {
        if (function_exists('random_bytes')) {
            try {
                return bin2hex(random_bytes(16));
            } catch (Exception $e) {
                // Fall back to wp_generate_password() below
            }
        }
        return wp_generate_password(32, false);
    }

    /**
     * @param mixed $value
     * @return array
     */
    public static function assertArray($value)
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @param $v
     * @return bool
     */
    public static function assertBool($v)
    {
        if (is_bool($v)) {
            return $v;
        }
        $v = strtolower((string)$v);
        return in_array($v, ['1', 'true', 'yes', 'y'], true);
    }
}
