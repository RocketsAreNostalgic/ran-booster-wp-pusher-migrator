![RAN Booster Migrator for WP Pusher — Move WP Pusher packages into Booster without reinstalling.](docs/assets/banner-1544x500.png)

# RAN Booster Migrator for WP Pusher

RAN Booster Migrator for WP Pusher is a free, temporary bridge for moving supported
plugin and theme records from an inactive WP Pusher installation into
RAN Booster.

This is Beta software for an administrator completing a one-time migration. It
is not another package manager and is intended to be removed after the retained
WP Pusher records have been adopted or migrated manually.

## What it does

- Finds retained GitHub and Bitbucket Cloud package rows from the exact
  supported WP Pusher schema.
- Passes one unchanged source row at a time through RAN Booster's Portability
  API 6 review and apply flow.
- Adopts packages with deployment Disabled.
- Keeps WP Pusher's database tables strictly read-only — source rows are never
  modified or deleted, so switching back to WP Pusher remains safe (deactivate
  RAN Booster first before re-activating WP Pusher) until you uninstall WP
  Pusher from WordPress Plugins.
- Detects packages already managed by Booster locally via Portability API 6
  (`is_package_managed()`) and marks them **Already managed by Booster**.
- Leaves unsupported GitLab rows visible for manual migration.

The bridge does not import credentials, install package files, enable
deployments, contact WP Pusher, delete WP Pusher, run its uninstaller, or remove
provider webhooks.

## Requirements

- WordPress 7.0 or newer and PHP 8.3 or newer.
- A single-site WordPress installation.
- WP Pusher installed but inactive, with supported retained schema and records.
- A compatible RAN Booster release exposing Portability API 6 and Admin Interaction API 3.
- For Bitbucket Cloud packages, the compatible RAN Booster for Bitbucket Cloud
  add-on installed and active.
- An existing replacement Booster credential profile for each private
  repository, including private Bitbucket repositories. Enter the saved
  credential ID (`cred_...`) shown on Booster's Credentials screen. The bridge never copies WP Pusher credentials.

Compatibility follows the actual ten-column retained schema and validated record
semantics, not an exact WP Pusher plugin version. The official 3.0.18 archive has
been explicitly inspected and is pinned for the current installed fixture. Its
database version declaration remains `1.0`; that declaration alone does not prove
compatibility. Unsupported schema, row values or inventory are refused before
adoption. This does not certify untested future WP Pusher versions.

The automated released-host certification is RAN Booster `v1.0.0-beta.60`,
which supplies Portability API 6 and Admin Interaction API 3. It verifies the
real declarations for this API 6 candidate, while remaining separate from the
installed migration acceptance gate: publication
remains held until the exact candidate completes the checklist in `RELEASE.md`.
`extra.ran-booster-core-certification` in `composer.json` records the exact tag
and commit. Runtime compatibility still depends on the loaded API markers and
facade types; `Requires Plugins` and matching version strings are not sufficient.

## Install

### Recommended: install and update from RAN Booster

RAN Booster installs and updates this add-on directly from its built-in
Extensions catalogue and registers native WordPress updates for it once
installed:

1. Install and activate a compatible RAN Booster release first.
2. In WordPress, open **Booster > Extensions**, locate
   **RAN Booster Migrator for WP Pusher**, and select **Install**.
3. Activate the plugin when prompted.
4. Future releases appear in WordPress under **Dashboard > Updates** and
   **Plugins** through RAN Booster's native extension updater.

### Offline or manual installation

This plugin is not distributed through WordPress.org. When you need an offline
or manually verified install, use the release ZIP attached to an immutable
release in this repository. GitHub's generated **Source code** archives are not
installable plugin packages.

1. Install and activate the compatible RAN Booster release first.
2. Open this repository's [Releases](https://github.com/RocketsAreNostalgic/ran-booster-wp-pusher-migrator/releases)
   page and select the intended immutable Beta release.
3. Download both
   `ran-booster-wp-pusher-migrator-<version>.zip` and its matching
   `.zip.sha256` file.
4. Verify the ZIP from the directory containing both downloads:

   ```sh
   shasum -a 256 -c ran-booster-wp-pusher-migrator-<version>.zip.sha256
   ```

5. In WordPress, open **Plugins > Add New Plugin > Upload Plugin**, choose the
   verified ZIP, and activate it.

To update manually without RAN Booster's Extensions updater, repeat the release
and checksum verification above, upload the newer ZIP through WordPress, and
confirm the replacement when prompted. The extension's `Update URI` header
prevents an unrelated WordPress.org package from being offered under the same
slug; updates come from RAN Booster's catalogue or this repository's immutable
releases.

## Migrate from WP Pusher

1. Back up the site and deactivate WP Pusher.
2. Install and activate this bridge beside a compatible RAN Booster release.
3. Open Booster's Transporter screen, choose **Migrate from WP Pusher**, and
   review one retained package at a time. Confirm the Bitbucket add-on is active
   before reviewing any Bitbucket rows.
4. Apply only candidates whose installed package and repository identity match.
   For private repositories, enter the saved Booster credential ID (`cred_...`)
   from Booster's Credentials screen.
5. Confirm the adopted Booster package is Disabled. Your WP Pusher database
   records are left untouched so switching back remains safe (deactivate RAN
   Booster first before re-activating WP Pusher).
6. After all rows are managed by Booster, delete WP Pusher through WordPress
   when you are ready. WP Pusher's uninstaller removes its local data and
   attempts to revoke the site's license activation.
7. Confirm the site activation is gone in the WP Pusher dashboard and review
   any provider-side deployment webhooks separately.
8. Verify the migrated packages, then remove this bridge.

The bridge is strictly read-only against WP Pusher's database tables and leaves
WP Pusher's settings and package table untouched for WP Pusher's own uninstaller.

## Provider support

- GitHub and Bitbucket Cloud package rows can be adopted when their matching
  Booster provider is available. Public Bitbucket repositories do not need a
  credential profile.
- Private Bitbucket repositories require the compatible Bitbucket Cloud add-on
  and an existing Bitbucket credential profile in Booster.
- GitLab package rows are retained and shown as **Cannot adopt**. Migrate those
  packages manually before removing WP Pusher.

## Help and security

Read [SUPPORT.md](SUPPORT.md) before opening a public issue. Report security
problems as [SECURITY.md](SECURITY.md) describes, never in a public issue.

Contributions use the repository workflow described in
[CONTRIBUTING.md](CONTRIBUTING.md). [RELEASE.md](RELEASE.md) defines the release
construction, verification, and publication process.

## Trademark notice

WP Pusher's name belongs to its owner. RAN Booster Migrator for WP Pusher is
independent and isn't affiliated with or endorsed by WP Pusher. See
[NOTICE.md](NOTICE.md).

## Development

Composer and pnpm install development tools only; the release ZIP contains
neither `vendor/` nor `node_modules/`.

```sh
composer install --no-interaction --prefer-dist
pnpm install --frozen-lockfile
pnpm check
composer check
```

### Repeatable local migration fixtures

The development-only fixture set provides eight local test plugins:
six repeatable GitHub adoption fixtures, one public Bitbucket provider/error
fixture, and one unsupported GitLab fixture. Run the reseed script with the
target WordPress public directory and its Local MySQL socket:

```sh
bash scripts/reseed-local-wp-pusher-fixtures.sh \
  "/path/to/site/app/public" \
  "/path/to/Local/run/site-id/mysql/mysqld.sock" \
  "http://localhost:10023"
```

The script verifies the expected site URL and exact WP Pusher table schema,
refuses to replace existing plugin paths, and inserts only missing WP Pusher
rows. It never deletes Booster management records. The first cycle tests
adoption; later reseeded cycles test the already-managed read-only detection
path. The fake Bitbucket repository is deliberately
unresolvable so **Check** exercises provider failure handling; the GitLab row
renders **Cannot adopt** without offering an action.

Historical source, archive, installed-candidate, and load-order evidence remains
under [`docs/`](docs/) for maintainers. It does not replace the release gate in
`RELEASE.md` for a new candidate.

The current [WordPress.org suitability decision](docs/wordpress-org-suitability.md)
limits distribution to the ZIP and checksum attached to the repository's
immutable releases.

## License

Licensed under [GPL-2.0-or-later](license.txt). That doesn't cover the Rockets
Are Nostalgic™ and RAN Booster™ names and logos, which are our trademarks. See
[Notices](NOTICE.md).

## WordPress frontend baseline

Frontend tooling pins the shared candidate `c7ca14dfadb6584ff3baa1884579f59b2b85c757`,
qualified in Starter, with WordPress Stylelint config 26.1.0, Stylelint 17.14.1
and Stylelint-SCSS 7.2.0. The [owner-approved upstream baseline](https://github.com/RocketsAreNostalgic/.github/issues/65#issuecomment-6077430975)
accepts upstream SCSS selector-check limitations and omits additional RAN
custom-property value validators. Source selection, product-specific exceptions,
build targets and existing quality/generated-asset gates remain repository-owned.
This adoption does not authorize package publication or release/manual acceptance.
