# RAN Booster Migrator for WP Pusher

This is a removable, one-source migration bridge, not a second package manager.
Keep the retained WP Pusher schema and record reader strictly read-only — never
write to or delete rows from WP Pusher's database tables. Never import legacy
credentials, enable deployment, contact providers, delete plugin files, or run
WP Pusher uninstall.

This source candidate uses Core Portability API 6 and Admin Interaction
API 3 request-local boundaries. The automated released-host tuple is Core
`v1.0.0-beta.60` (Portability API 6); it certifies the current declaration
surface, while exact-candidate installed/manual acceptance remains required.
Core publishes no logging capability to this add-on. Do not duplicate Core
identity, repository resolution, adoption, or package mutation logic.

Preserve the PHP 8.3 baseline, the `RAN\BoosterWpPusherMigrator` namespace,
the small custom runtime autoloader, and the absence of activation,
deactivation, or uninstall hooks. Keep PSR-4 class filenames. Owned runtime
methods, properties, parameters, and local variables use `snake_case`; use the
matching Admin Interaction API 3 `snake_case` signatures, and use `snake_case`
for owned test doubles and CLI helpers. PHPUnit lifecycle overrides and native
`ZipArchive` properties retain exact explained exceptions. Keep the exact
runtime API and facade checks even though the plugin header declares
`Requires Plugins: ran-booster`: the header cannot guarantee that the loaded
Booster generation is compatible.

The plugin ships its small CSS files directly and has no JavaScript or compiled
asset pipeline. Keep pnpm limited to WordPress CSS linting and formatting unless
the runtime assets genuinely outgrow that model.

## Critical: nothing from a local machine goes public

Treat everything on GitHub as public: PR and issue titles and bodies, comments, reviews, commit
messages, branch names, release notes, source, and docs. Editing a post doesn't remove the old text.

- **Never include** a real path from your machine (`/Users/...`, `/home/<name>/...`, `C:\...`,
  `file://...`, a worktree, or a temporary folder), a computer or login name (GitHub usernames are
  fine), a local site's name or URL (plain `localhost` is fine), or a link that only opens on one
  machine (`t3-thread://...`). This includes pasted commands, test output, and screenshots.
- **Write instead** a path inside the repository, or `/path/to/ran-booster-wp-pusher-migrator` if it
  has to be absolute. To link to a file, use its full `https://github.com/...` address at a commit.
- **Check before you commit or post.** Search the exact text for your home folder, login name, and
  local site names, then run this on it:

  ```sh
  grep -nE '/Users/|/home/|file://|t3-thread:|Local( |%20)Sites|/private/tmp|/var/folders|[A-Za-z]:\\|\.local([^[:alnum:]_-]|$)'
  ```

  Don't go ahead until every match is gone or is a made-up example. Reviewers check the PR's title,
  body, comments, and commit messages as well as the diff.
- **If something is already public,** edit the post, or fix the file in a new commit. Never rewrite
  pushed history. Then tell the owner. Pass this rule on to every agent you brief.

## Quality profile, workflow, and ownership

- **Worktree & checkout hygiene:** Do not create unrequested clones, extra worktrees, or
  stacked/accumulator branches; report unexpected local worktrees or branches without reusing,
  switching to, or deleting them. A PR reviewer may use one temporary `git worktree add --detach`
  outside this repository and any WordPress site tree (no commits or branches) and must remove it
  when done.
- **Standards ownership:** `rocketsarenostalgic/coding-standards` owns the shared PHP/WordPress coding ancestry
  only; `@rocketsarenostalgic/quality-config` owns the upstream WordPress Stylelint and Prettier
  ancestry. This repository owns its WordPress 7.0 and PHP 8.3 floors,
  `RAN\BoosterWpPusherMigrator` prefix/identity policy, `assets/**/*.css` scope, receiver-specific
  foreign signatures, narrow test/helper exceptions, and every Core/release-specific contract.
- **Local gates:** Run `pnpm check` and `composer check` before handoff (`composer check` includes
  `composer test:analysis-contract` and `composer test:analysis-coverage-contract`).
  `composer standards` / `composer standards:fix` apply `.phpcs.xml.dist` with identical rules and
  scope (`RANOwnedMethods` covers inherited classes too). All disable/enable spans, sniff-wide
  ignores, inline `phpcs:set` changes, and PHPCS/PHPCBF-only attributes are rejected by the token
  and profile guards; retained exceptions name an exact diagnostic at the smallest practical
  occurrence with a reason and require independent review (see
  `docs/migrator-owned-naming-inventory.md`).
- **PHPStan level 8 analysis:** `composer analyze` blocks at level 8 across production and both
  development worlds (recursive `tests/` and `scripts/` discovery, using pinned Core declarations
  for installed-candidate and paired source-candidate proofs rather than PHPUnit doubles). No
  maintained PHP file is exempt and no baseline is permitted; new production paths must be selected
  or fail before analysis, and tests/scripts stay excluded from production symbol scanning. Its
  first run prepares the pinned Core source tree (and historical `beta.7` receiver) under `vendor/`
  (`composer analysis:setup` prepares explicitly; never substitute PHPUnit doubles or a floating
  Core checkout). `composer analyze:certified` separately verifies the immutable tagged Core and
  analyzes production against it; release-candidate Quality and Release Please require that gate.
  Keep the analysis-only WP-CLI output declaration out of execution/autoload, retain exact local
  annotations only for locked PHPStan CLI internals and the historical API-2/API-3/`beta.7`
  comparison proofs, and preserve `composer analysis:coverage -- <zip>` single-build archive
  verification.
- **Specialist gates:** The single-build runtime archive, exact certified-Core API proof,
  release-candidate validation, installed/readback evidence, and immutable-release publication
  rules remain repository-owned specialist gates and must not be weakened to fit the organisation
  baseline. Green source Quality alone is not released-host or installed acceptance.
- **Merging and releases (Profile B):** Use Conventional Commits and follow [RELEASE.md](RELEASE.md)
  as the single source of truth for versioning, packaging, release assets, and disposable-site
  evidence. Every PR requires independent review against its exact base/head SHAs, and **agents
  never merge without explicit owner authorization** for that specific PR (including Release Please
  PRs). Prefer **Squash and merge** for ordinary PRs, never rebase-merge, and **use Create a merge
  commit (never squash or rebase) for `chore(main): release ...` PRs**. Release Please owns
  version/changelog/release-PR/tag/draft-release lifecycle; the pinned shared Profile B workflow
  owns exact tested-asset promotion.

## Splits and pre-implementation LoC budget gate

- **Split only at a one-way boundary.** A new helper or collaborator takes values in and returns a
  result. It never changes its caller's state (by reference, callback, or shared mutable object),
  never takes a flag that selects one caller's behavior, and never only forwards a call. Injected
  dependencies such as clocks or WordPress readers are fine; otherwise keep the code together.
- **Pre-implementation LoC budget gate:** Before coding any PR projected to exceed **`+100` net
  production NCLOC** (or **`+400` net test NCLOC**), **any `perf` change exceeding `+50` net
  production NCLOC**, or **any work that would exceed an already-approved feature budget**, stop
  and obtain explicit maintainer sign-off with receipts: exact projected prod/test NCLOC delta, why
  simplifying existing code cannot solve it, and — for `perf` — a measured before/after benchmark
  on a representative production setup (e.g. warm OPcache, not cold-only micro-cases) proving the
  gain justifies the complexity. Lightweight spikes and prototypes used to size the change or
  gather these receipts are allowed before sign-off; do not open the implementation PR from them
  until it is given. Once a feature's projected budget is approved, proceed without re-gating
  unless implementation exceeds it. Adding `0` new concrete types never exempts net growth poured
  into existing files.

## External AI agent prohibition and attribution

Do not invoke, delegate work to, tag, enable, or otherwise use Blacksmith [code]smith,
`@codesmith-bot`, Blacksmith Autofix, Blacksmith CI Tuning, Blacksmith Testbox agents,
or any other Blacksmith AI/agent feature.

Blacksmith may be used only as infrastructure for ordinary GitHub Actions runners where
the repository workflow explicitly specifies a Blacksmith runner.

Do not click or trigger "Enable autofix", do not ask [code]smith to investigate or repair
CI, and do not call Blacksmith agent/MCP/CLI/API features that perform AI inference.

If CI fails, inspect GitHub Actions logs directly and diagnose/fix the failure yourself.

This prohibition is a cost-control requirement and must not be overridden by convenience,
CI failure, review comments, or suggestions from GitHub/Blacksmith UI.

AI tools are tools, not authors: never add `Co-Authored-By`, `Generated with`, or any AI
attribution to commits, PRs, issues, reviews, release notes, or docs.
