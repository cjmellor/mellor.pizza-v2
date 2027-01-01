To upgrade the PHP version of a Laravel app, check which PHP versions your Laravel version supports, fix what Composer blocks, and run your tests on the new PHP. Then switch staging and production and restart the workers. From PHP 8.2, move to PHP 8.5 if your Laravel version allows it, or to PHP 8.4 on Laravel 11.

This guide is for Laravel apps. Most steps also work for any PHP app, such as plain PHP or Symfony.

PHP 8.2 reached end of life on 31 December 2026. My article on [PHP 8.2 end of life and the November 2026 security release](/articles/php-8-2-end-of-life-laravel) covers what that means for your servers. This page covers the upgrade itself.

## Key takeaways

1. PHP 8.2 reached end of life on 31 December 2026 and gets no more security fixes. PHP 8.4 gets security fixes until 31 December 2028, and PHP 8.5 until 31 December 2029 ([php.net](https://www.php.net/supported-versions.php)).
2. Laravel 11 runs on PHP 8.2 to 8.4, and Laravel 12 on PHP 8.2 to 8.5. Laravel 13 needs PHP 8.3 or newer ([Laravel release notes](https://laravel.com/docs/13.x/releases)).
3. A move from PHP 8.2 to 8.5 crosses three migration guides: 8.3, 8.4 and 8.5.
4. Keep the old PHP version installed until the new one has run clean in production. Rollback is then a config switch.

## Which PHP versions does each Laravel version support?

This is Laravel's PHP version compatibility table, from [Laravel's support policy](https://laravel.com/docs/13.x/releases).

| Laravel | PHP versions supported | Bug fixes until  | Security fixes until |
| ------- | ---------------------- | ---------------- | -------------------- |
| 10      | 8.1 to 8.3             | 6 August 2024    | 4 February 2025      |
| 11      | 8.2 to 8.4             | 3 September 2025 | 12 March 2026        |
| 12      | 8.2 to 8.5             | 13 August 2026   | 24 February 2027     |
| 13      | 8.3 to 8.6             | Q3 2027          | 17 March 2028        |

This is what each row means for an app on PHP 8.2:

- **Laravel 10.** The newest PHP you can reach is 8.3. Laravel 10 no longer gets security fixes, so upgrade the framework first.
- **Laravel 11.** You can move to PHP 8.4. Laravel 11 stopped getting security fixes on 12 March 2026, so plan the move to Laravel 12 as well.
- **Laravel 12.** You can go straight to PHP 8.5 without changing Laravel. Laravel 12 gets security fixes until 24 February 2027.
- **Laravel 13.** Laravel 13 needs PHP 8.3 or newer, so an app on Laravel 13 is already off PHP 8.2. PHP 8.6 is the newest version Laravel lists for it.

PHP's own support dates, from [php.net](https://www.php.net/supported-versions.php):

| PHP branch | Active support until | Security support until |
| ---------- | -------------------- | ---------------------- |
| 8.2        | 31 December 2024     | 31 December 2026       |
| 8.3        | 31 December 2025     | 31 December 2027       |
| 8.4        | 31 December 2026     | 31 December 2028       |
| 8.5        | 31 December 2027     | 31 December 2029       |

I checked these versions and dates on 1 January 2027.

## Which PHP version should I upgrade my Laravel app to?

Pick the newest PHP version that your Laravel version and every package support. For most apps that leave PHP 8.2, that's PHP 8.5 on Laravel 12, or PHP 8.4 on Laravel 11.

PHP 8.5 gets security fixes until 31 December 2029, a year longer than PHP 8.4. Active support for PHP 8.4 ended on 31 December 2026, so it now gets security fixes only. On Laravel 12, the PHP version for most apps is 8.5.

PHP 8.6 came out on 19 November 2026. Laravel 13 lists it, but Laravel 12 doesn't. To get there from PHP 8.2, move to PHP 8.5 first, then upgrade to Laravel 13, then move to 8.6. My [PHP 8.6 for Laravel article](/articles/php-8-6-laravel) covers what to check first.

## Do I have to upgrade Laravel to upgrade PHP?

Only if your Laravel version doesn't support the PHP version you want. Laravel 10 stops at PHP 8.3 and Laravel 11 at PHP 8.4, so PHP 8.5 needs Laravel 12 or 13.

Change one thing at a time. Laravel 11 and 12 both run on PHP 8.2, so on Laravel 10 you can upgrade the framework before you change PHP. Laravel 13 needs PHP 8.3 or newer, so change PHP before you move to Laravel 13.

Upgrade one major Laravel version at a time, with Laravel's guide for the next version, such as the [Laravel 12 upgrade guide](https://laravel.com/docs/12.x/upgrade). This page doesn't cover the framework upgrade.

## What breaks when you move from PHP 8.2 to 8.4 or 8.5?

Mostly deprecations, missing extensions, and packages that have no release for the new PHP version. A deprecation only logs a warning, so the app keeps running, but a later PHP version can remove the feature.

These are the changes from php.net's migration guides that I'd look for first in a Laravel app.

From the [PHP 8.3 migration guide](https://www.php.net/manual/en/migration83.php):

- Calls to `get_class()` and `get_parent_class()` without arguments are deprecated.
- `++` on an empty or non-alphanumeric string is deprecated. So is `--` on an empty or non-numeric string.
- `range()` throws a `TypeError` or `ValueError` for some inputs it used to accept.

From the [PHP 8.4 migration guide](https://www.php.net/manual/en/migration84.php):

- Implicitly nullable parameter types are deprecated. Write `?Type $value = null`, not `Type $value = null`.
- `exit()` and `die()` behave more like functions, and they throw a `TypeError` for an invalid argument type.
- The `E_STRICT` constant is deprecated.
- Some resources are now objects, such as the DBA connections. Code that checks them with `is_resource()` needs to change.

From the [PHP 8.5 migration guide](https://www.php.net/manual/en/migration85.php):

- The backtick operator, an alias for `shell_exec()`, is deprecated.
- The cast names `(boolean)`, `(integer)`, `(double)` and `(binary)` are deprecated. Use `(bool)`, `(int)`, `(float)` and `(string)`.
- `null` as an array offset, or as the key in `array_key_exists()`, is deprecated.
- `__sleep()` and `__wakeup()` are soft-deprecated. Use `__serialize()` and `__unserialize()`.
- OPcache is always built in. A `zend_extension=opcache.so` line in `php.ini` now emits a warning.
- The `disable_classes` INI setting is removed.

To find these in your app, run the test suite with deprecations logged, run Rector with the PHP set for your target version, and run PHPStan at the level your project already uses. Step 5 has the commands.

A Laravel app needs one extra setting for the test run. Laravel ignores PHP deprecations while tests run, unless `LOG_DEPRECATIONS_WHILE_TESTING` is set. Without it, `error_reporting(E_ALL)` and PHPUnit's `--display-deprecations` can both show nothing.

Check extensions too. Compare `php8.2 -m` with `php8.5 -m` and install anything that's missing.

## How do I upgrade PHP on Laravel Forge, Docker or Ubuntu?

Install the new PHP version next to the old one, then switch the site to it. The old version stays installed, so rollback is a switch back.

### Laravel Forge

1. On the server's dashboard, open **Runtime**, then **PHP**, and click **Install version**. Forge creates a PHP-FPM process for the new version ([Forge PHP docs](https://forge.laravel.com/docs/servers/php)).
2. Install the PHP extensions the site needs for the new version. Forge warns that a missing extension can make the site unresponsive.
3. In the site's **Settings** tab, change the PHP version. Forge points the site's Nginx config at the new PHP-FPM socket and reloads it ([Forge site docs](https://forge.laravel.com/docs/sites/the-basics)).
4. Check your daemons and scheduled jobs. The deploy script's `$FORGE_PHP` follows the site's version, but a command that calls `php` uses the server's CLI default. Make the new version the CLI default, or write the version into the command, such as `php8.5`.

### Docker

Change the base image tag, rebuild, and check the version from inside the new image. Keep the old image tag so that you can roll back.

```dockerfile
FROM php:8.5-fpm
```

```bash
docker build --pull -t myapp:php8.5 .
docker run --rm myapp:php8.5 php -v
docker run --rm myapp:php8.5 php -m
```

`php -v` should show PHP 8.5, and `php -m` should list every extension your Dockerfile installs.

### Ubuntu or Debian

Install the new PHP-FPM and the same extensions next to the old version, then point the web server at the new socket. If your distro doesn't ship the version you need, use the repository at [packages.sury.org](https://packages.sury.org/php/README.txt). The old `ppa:ondrej/php` PPA is frozen and no longer gets updates.

List the PHP 8.2 packages you have, then install the 8.5 version of each one:

```bash
dpkg -l 'php8.2*' | awk '/^ii/ {print $2}'
sudo apt install php8.5-fpm php8.5-cli php8.5-mbstring php8.5-xml php8.5-curl php8.5-mysql
php8.5 -m
```

If `apt` finds no package for an extension, check whether PHP 8.5 has it built in, as it does for OPcache. If you changed your FPM pool, copy it from `/etc/php/8.2/fpm/pool.d/` to `/etc/php/8.5/fpm/pool.d/` and give it a new `listen` socket. Then point Nginx at the new socket:

```nginx
fastcgi_pass unix:/run/php/php8.5-fpm.sock;
```

```bash
sudo nginx -t && sudo systemctl reload nginx
sudo update-alternatives --set php /usr/bin/php8.5
```

The last command changes the CLI default, which queue workers and the scheduler use when they call `php`.

On every setup, check the PHP version that serves web requests, not only `php -v`. The section on how to check which PHP version your server runs, in my [PHP 8.2 end of life article](/articles/php-8-2-end-of-life-laravel), lists the ways.

## How do I roll back if the upgrade goes wrong?

Switch the site, FPM pool or image tag back to the old PHP version, then restart the workers. That works only if the old version is still installed and the deployed code still runs on it.

- Keep the old PHP-FPM pool and socket in place until the new version has run clean.
- Keep the previous Docker image tag.
- Keep `composer.lock` installable on the old PHP until the switch has settled. Step 4 explains how.
- Switch outside your busiest hours. Watch the logs and the queue until they're clean.

## How do I upgrade the PHP version of a Laravel app, step by step?

Find what runs, pick a target, clear the Composer blockers and deprecations, and test on both PHP versions. Then switch staging, then production, and remove the old version once the new one runs clean.

### 1. Find what actually runs

Check the PHP version that serves web requests, the CLI PHP version and your Laravel version.

```bash
php -v
php-fpm8.2 -v
php artisan about --only=environment
composer show laravel/framework
```

`php artisan about` shows the Laravel version and the CLI PHP version. The CLI and the web server can run different PHP versions, so check both. My [PHP 8.2 end of life article](/articles/php-8-2-end-of-life-laravel) lists more ways to check the PHP that serves requests. You can also check your versions with the [PHP and Laravel end-of-life checker](/php-laravel-end-of-life-checker).

### 2. Pick the target PHP version

Use the compatibility table to pick the newest PHP version that your Laravel version supports.

That's PHP 8.6 on Laravel 13, PHP 8.5 on Laravel 12, or PHP 8.4 on Laravel 11. On Laravel 10, upgrade Laravel first. The commands in this guide use 8.5, so change the version if your target is different.

### 3. Check what Composer blocks

Ask Composer which installed packages block the target PHP version.

```bash
composer why-not php 8.5.0
composer outdated --direct
```

If nothing blocks the upgrade, Composer prints `There is no installed package depending on "php" in versions not matching 8.5.0`. Otherwise, it lists each package and the PHP versions it allows. `composer outdated --direct` shows which of your direct dependencies have newer releases.

### 4. Update or replace the blocking packages

On a new branch, update each blocking package to a release that supports the target PHP version, then commit `composer.lock`.

```bash
git switch -c upgrade-php-8.5
composer update vendor/package --with-all-dependencies
```

Replace `vendor/package` with each package from step 3. If a package has no release for the new PHP version, replace it or remove it.

Keep the lock file installable on PHP 8.2 until you switch. Then a rollback only switches PHP. If `composer.json` sets `config.platform.php`, Composer resolves packages for that version, so leave it at 8.2 for now. If a blocking package needs the new PHP version for its fix, deploy that update together with the PHP switch.

### 5. Fix deprecations and removals

Run Rector with the PHP set for your target version, then run PHPStan and the test suite with deprecations logged.

```php
<?php

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([__DIR__.'/app', __DIR__.'/config', __DIR__.'/database', __DIR__.'/routes', __DIR__.'/tests'])
    ->withPhpSets(php85: true);
```

```bash
vendor/bin/rector --dry-run
vendor/bin/phpstan analyse
LOG_DEPRECATIONS_CHANNEL=single LOG_DEPRECATIONS_WHILE_TESTING=true php artisan test
grep -i deprecated storage/logs/laravel.log
```

The `grep` should find nothing once the fixes are in. Rector's PHP sets also change code to newer syntax that PHP 8.2 can't run. Review the dry run, and keep only the changes that still run on 8.2, or ship the rest with the PHP switch.

An AI coding agent can make these mechanical edits and read the Rector and PHPStan output. If one does, review every diff and let the tests decide. I use Claude Code day to day, and I review every change before it merges.

### 6. Run the tests on both PHP versions in CI

Add a GitHub Actions matrix that runs the test suite on the old PHP version and the new one.

```yaml
name: tests

on: [push, pull_request]

jobs:
    tests:
        runs-on: ubuntu-latest
        strategy:
            fail-fast: false
            matrix:
                php: ['8.2', '8.5']
        steps:
            - uses: actions/checkout@v7
            - uses: shivammathur/setup-php@v2
              with:
                  php-version: ${{ matrix.php }}
                  coverage: none
            - run: composer install --no-interaction --prefer-dist
            - run: composer check-platform-reqs
            - run: php artisan test
```

Both jobs should pass. If `composer install` fails on 8.2, a package in the lock file needs the newer PHP version. Go back to step 4. Add the `extensions` input from the [setup-php docs](https://github.com/shivammathur/setup-php) if your app needs extensions that aren't loaded by default.

### 7. Switch staging, then production

Install the new PHP version next to the old one, switch the site to it, then restart every long-running PHP process.

```bash
php artisan queue:restart
php artisan horizon:terminate
```

Run `queue:restart` if you use queue workers, and `horizon:terminate` if you use Horizon. A process manager such as Supervisor has to start them again, with the new PHP binary. If you run Octane, restart it through your process manager. On a server without Forge or Docker, restart PHP-FPM as well, for example with `sudo systemctl restart php8.5-fpm`.

Then load a page and confirm the PHP version from a web request, not only from the CLI. The section on Forge, Docker and Ubuntu has the switch for each setup.

### 8. Watch, then clean up

Watch the logs, failed jobs and error tracking until they're clean. Then remove the old PHP version and raise the PHP constraint in `composer.json`.

```bash
tail -f storage/logs/laravel.log
php artisan queue:failed
```

Once production has run clean on the new version, update `require.php` and `config.platform.php` in `composer.json`, then refresh the lock file:

```json
"require": {
    "php": "^8.5"
}
```

```bash
composer update --lock
```

Remove PHP 8.2 from the CI matrix and the server, and write the upgrade date in the repo's docs.

## What I've seen in my own Laravel upgrades

I've upgraded Laravel apps through every major version: Laravel 8 to 9, 9 to 10, 10 to 11, 11 to 12 and 12 to 13. I've never had downtime from an upgrade.

Before AI, each of those upgrades took me about 1 to 2 days. With AI, it now takes under an hour. That's my own experience, not a benchmark. It assumes I review every change and the test suite passes before anything merges. AI does the mechanical edits, and I check the result.

Laravel 11 changed a lot. It brought a new, slimmer application structure with fewer service providers, middleware and configuration files ([Laravel 11 release notes](https://laravel.com/docs/11.x/releases)). Its [upgrade guide](https://laravel.com/docs/11.x/upgrade) marks six changes as high impact, and it advises Laravel 10 apps not to move to the new structure. That's why the 10 to 11 upgrade was the hardest of the ones I've done. So much changed that the work was making sure everything was still correct afterwards.

When the php2shell PHP vulnerability landed, I flagged it to my client's team on release day. On my own server the OS packages couldn't deliver the fix, so I built a containerised PHP-FPM 8.4.27 the same day and moved three production sites onto it with no downtime and a tested rollback. The [security review page](/app-security-review) has more about that.

## Frequently asked questions

### Is PHP 8.2 still supported?

No. PHP 8.2 reached end of life on 31 December 2026. The PHP project no longer releases fixes for it, security fixes included.

### Is PHP 8.4 still supported?

Yes, for security fixes only. Active support for PHP 8.4 ended on 31 December 2026, and security fixes continue until 31 December 2028.

### Can I upgrade straight from PHP 8.2 to 8.5?

Yes, if your Laravel version and your packages support PHP 8.5. You don't need to install 8.3 and 8.4 on the way. Read all three migration guides, because the changes in each one apply to you.

### Will my Laravel app stop working on PHP 8.2?

No. PHP 8.2 keeps running, but it gets no more security fixes, so a new PHP bug stays open on your servers. My [PHP 8.2 end of life article](/articles/php-8-2-end-of-life-laravel) covers the risk.

### How long does a PHP upgrade take?

It depends on how many packages block the new version and how much of the app your tests cover. For my own Laravel upgrades, it was 1 to 2 days before AI, under an hour now, with every change reviewed and the tests passing.

### Do I need to upgrade Laravel too?

Only if your Laravel version doesn't support the PHP version you want. Laravel 10 stops at PHP 8.3 and Laravel 11 at PHP 8.4, so PHP 8.5 needs Laravel 12 or 13.

### Can you do the upgrade for me?

Yes. The [PHP patch and upgrade check](/app-security-review#php-patch-check) gives you a written plan, and I can do the upgrade through my [Laravel and PHP upgrades](/services/laravel-php-upgrades) service.

## Sources

I checked every version, date and command on this page on 7 December 2026, and the PHP and Laravel support tables again on 1 January 2027, against these sources:

- [PHP supported versions](https://www.php.net/supported-versions.php) on php.net
- php.net's migration guides for [PHP 8.3](https://www.php.net/manual/en/migration83.php), [PHP 8.4](https://www.php.net/manual/en/migration84.php) and [PHP 8.5](https://www.php.net/manual/en/migration85.php)
- [Laravel 13 release notes and support policy](https://laravel.com/docs/13.x/releases)
- Laravel Forge docs on [PHP versions](https://forge.laravel.com/docs/servers/php) and [sites](https://forge.laravel.com/docs/sites/the-basics)
- [Composer command-line docs](https://getcomposer.org/doc/03-cli.md)

## Related reading

- [PHP 8.2 end of life and the November 2026 security release](/articles/php-8-2-end-of-life-laravel)
- [PHP 8.6 for Laravel: what's new, and should you upgrade yet?](/articles/php-8-6-laravel)
- [PHP patch and upgrade check](/app-security-review#php-patch-check)
- [Hire a remote Laravel and PHP contractor](/services/laravel-php-contractor)
- [App rescue for rushed and AI-built apps](/services/app-rescue)
