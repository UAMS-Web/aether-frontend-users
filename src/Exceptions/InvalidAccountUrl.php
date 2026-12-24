<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers\Exceptions;

use InvalidArgumentException;

/**
 * A configured account page address is not a site-relative path.
 */
final class InvalidAccountUrl extends InvalidArgumentException
{
    /**
     * Build the error for one `urls` setting.
     *
     * @param  string  $key  The setting under `aether-frontend-users.urls`.
     * @param  mixed  $value  The value it holds.
     * @return self The exception, naming the setting, the value and the fix.
     */
    public static function forSetting(string $key, mixed $value): self
    {
        // Describe the value without printing anything but a short scalar
        $shown = is_string($value) ? '"'.addcslashes($value, "\0..\37\177\"\\").'"' : get_debug_type($value);

        return new self(sprintf(
            'The setting aether-frontend-users.urls.%s is %s, which is not a site-relative path. '
            .'Set it to a path that starts with a single "/", such as "/%s", or remove it to use the default.',
            $key,
            $shown,
            str_replace('_', '-', $key),
        ));
    }
}
