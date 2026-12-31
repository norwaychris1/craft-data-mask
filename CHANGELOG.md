# Release Notes for Data Mask, for Craft

## 1.0.0 - 2026-12-31

### Added
- Initial release.
- One console command, `php craft urgesta-data-mask/mask`, that replaces user names and emails, address details and the text, email and URL fields you list with made-up values.
- Refuses to run when the environment is production, or is not named. Only the environments you allow can run it.
- Asks you to type the database name before it changes anything. `--dry-run` counts what would change and changes nothing.
- `--keep` leaves chosen users as they are, for example the developer who needs to sign in. A made-up username or email never matches a kept user's.
- The run is one database transaction, so an error part way leaves nothing half masked.
- Drops the search index rows of every changed element, because they still hold the old words.
- The plugin handle is `urgesta-data-mask`, so the install command is `php craft plugin/install urgesta-data-mask` and the config file is `config/urgesta-data-mask.php`.
