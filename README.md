# Data Mask, for Craft

Data Mask is one console command that overwrites people's details in a local or staging copy of your Craft database with made-up values, so you can work on real content without working on real people's names, emails and addresses.

It is a plugin for Craft CMS 5. It needs PHP 8.2 or later. It has no control panel screen and no web address: it runs only from the command line.

## Install

On the copy you want to mask, not on production:

```
composer require urgesta/craft-data-mask
php craft plugin/install urgesta-data-mask
```

## Use

First count what would change. Nothing is written:

```
php craft urgesta-data-mask/mask --dry-run
```

Then run it. It asks you to type the name of the database before it changes anything:

```
php craft urgesta-data-mask/mask --keep=yourusername --fields=phone,notes
```

For a run with no keyboard, such as a script that refreshes a staging site, give the database name as the answer:

```
php craft urgesta-data-mask/mask --confirm-database=mysite_staging
```

### What it changes

- Users: username, email, first name, last name and full name. The username becomes `user` and the user's id, and the email becomes `user` and the id, then the domain `example.test`, so nothing clashes and nothing can be delivered. If a user you keep already has one of those names (a kept user called `user4`, say), the masked user gets `user4-2` instead, so no two people share a sign-in. Passwords are not changed. Use `--keep` for the user you sign in as, because that user's username and email are masked like the others.
- Addresses: names, organisation, address lines, town, region and postcodes. The country stays.
- The fields you list: plain text, email and URL fields, in every entry, user, address and revision that holds one. A field of any other kind is refused by name, and nothing is changed.
- The search index rows of everything it changed are dropped, because they still hold the old words. Rebuild them with `php craft resave/users --update-search-index` and the same for your entries.

The same person gets the same made-up name every time they appear in one run. The key that links them is random and thrown away when the run ends.

### Options

| Option | What it does |
| --- | --- |
| `--dry-run` | Counts what would change and changes nothing. |
| `--fields=a,b` | Handles of text, email and URL fields to mask as well. |
| `--keep=a,b` | Usernames or email addresses to leave as they are. |
| `--confirm-database=NAME` | The database name, typed in advance, for a run with no keyboard. |

### Settings

Put these in `config/urgesta-data-mask.php` if you want them to apply every time:

```php
<?php

return [
    // Environments (CRAFT_ENVIRONMENT) the command may run in. Production names are refused even if listed.
    'allowedEnvironments' => ['dev', 'local', 'staging', 'qa'],
    'fields' => ['phone', 'notes'],
    'keep' => ['yourusername'],
];
```

## Safety

- It will not run when `CRAFT_ENVIRONMENT` is `production`, `prod` or `live`, whatever the settings say. It will not run when the environment is not set. An environment such as `qa` has to be listed in `allowedEnvironments` first.
- It changes the database in the project it runs in. Check which database that is: it asks you to type the name for that reason.
- The whole run is one database transaction: if it stops with an error part way, every change it made is undone and nothing is left half masked. Once it finishes there is no undo, so take a copy first if you want to keep the originals.
- It writes over values and never copies them. It prints counts only, never a name or an email.
- It does not touch the system email settings (the from address) or anything in the project config, only the people and fields above.
- A database backup, a log, or a copy of the site made before the run still holds the original details. Data Mask cannot reach those.

## What it stores

Nothing. It keeps no table and no file, and sends nothing to any outside server.

## Support

Issues go in the public GitHub repository: https://github.com/norwaychris1/craft-data-mask/issues
