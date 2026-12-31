<?php

namespace urgesta\datamask\support;

/**
 * Decides whether the masking command may run. Pure PHP, so it is unit tested without Craft.
 * Production names are always refused, even if someone lists them as allowed. An environment that is not named at all is refused too.
 */
class EnvGuard
{
    public const PRODUCTION = ['production', 'prod', 'live'];
    public const DEFAULT_ALLOWED = ['dev', 'development', 'local', 'staging', 'test'];

    /** Returns an empty string when the run may go ahead, otherwise a plain reason. */
    public static function refusal(?string $environment, array $allowed): string
    {
        $env = strtolower(trim((string)$environment));
        if ($env === '') {
            return 'The environment is not set (CRAFT_ENVIRONMENT). Data Mask will not run when it cannot tell which copy of the site this is.';
        }
        if (in_array($env, self::PRODUCTION, true)) {
            return "The environment is \"$env\". Data Mask never runs on a production site.";
        }
        $allowed = array_map(fn($a) => strtolower(trim((string)$a)), $allowed);
        $allowed = array_values(array_diff($allowed, self::PRODUCTION));
        if (!in_array($env, $allowed, true)) {
            return "The environment \"$env\" is not in the list of environments Data Mask may run in (" . implode(', ', $allowed) . '). Add it to allowedEnvironments in config/urgesta-data-mask.php if it is a copy.';
        }
        return '';
    }

    /** The person confirms by typing the name of the database that will be changed. */
    public static function confirmed(string $typed, string $databaseName): bool
    {
        $databaseName = trim($databaseName);
        return $databaseName !== '' && trim($typed) === $databaseName;
    }
}
