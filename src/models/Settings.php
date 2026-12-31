<?php

namespace urgesta\datamask\models;

use craft\base\Model;
use urgesta\datamask\support\EnvGuard;

class Settings extends Model
{
    /** Environments (CRAFT_ENVIRONMENT) the command may run in. Production names are refused even if listed. */
    public array $allowedEnvironments = EnvGuard::DEFAULT_ALLOWED;

    /** Handles of text, email and URL fields to mask as well. The --fields option adds to these. */
    public array $fields = [];

    /** Usernames or emails of people to leave as they are, for example the developer who needs to sign in. The --keep option adds to these. */
    public array $keep = [];

    protected function defineRules(): array
    {
        return [
            [['allowedEnvironments', 'fields', 'keep'], 'each', 'rule' => ['string']],
        ];
    }
}
