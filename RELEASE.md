# Prerelease guide

Release Please owns the Beta version proposal, synchronized plugin-header and
`package.json` versions, `CHANGELOG.md`, tag identity, and GitHub Release
lifecycle. Ordinary changes use a Conventional Commit pull-request title; do not
edit generated release metadata or add a manual `Release-As` footer.

The `0.0.0` manifest value is the intentional boundary used when the current
prerelease line was rebooted. Release Please remains the sole versioning engine.

## Product release contract

RAN Booster Migrator for WP Pusher is a Profile B consumer because the installable
ZIP is an authoritative built artifact rather than GitHub's generated source
archive.

The repository-local contract remains:

- build one deterministic ZIP from one explicit full source commit;
- verify the ZIP against the committed allowlist and plugin metadata;
- require the plugin header, package manifest, and Release Please manifest to
  agree on the version;
- verify the exact certified RAN Booster Core tag/commit and its Portability API
  6 and Admin Interaction API 3 surfaces;
- retain the repository-specific installed/manual migration evidence required
  by the product.

The automated released-host certification selects immutable Booster
`v1.0.0-beta.60` with Portability API 6 and Admin Interaction API 3.
The sole machine-readable tag/full-commit tuple is
`extra.ran-booster-core-certification` in `composer.json`. This automated
certification is not a runtime Core pin and does not replace the installed-site
release gate.

Build and verify locally from one explicit commit:

```sh
bash scripts/build-release.sh "<full-source-commit>"
bash scripts/verify-release.sh \
  "dist/ran-booster-wp-pusher-migrator-<version>.zip" \
  "<same-full-source-commit>"
```

## Blocking release-PR gate

**Do not merge a Release Please pull request until this gate is complete for
that exact candidate head and its built ZIP.** Record the exact candidate SHA,
ZIP SHA-256, certified Booster tag, date, disposable-site identity, and the
result of each item on the release pull request before merge.

1. Run `composer analyze:certified` against the matching immutable Core. The
   selected beta.60 tuple supplies Portability6 / Admin Interaction3. Changing
   this tuple requires a genuine immutable release and fresh automated proof;
   items 3–5 remain the separate owner-verified installed acceptance gate.
   Both release-candidate Quality and the
   Release Please caller enforce real released-Core analysis; source-only Quality
   cannot authorize publication. Then run `composer validate --strict --no-check-publish`, `pnpm install
   --frozen-lockfile`, `pnpm check`, and `composer check` against the exact
   candidate.
2. Build twice from clean checkouts of that candidate and confirm matching ZIP
   SHA-256 hashes. Inspect the allowlisted ZIP: one
   `ran-booster-wp-pusher-migrator/` root and no tests, tools, workflows,
   scripts, dependency directories, or repository metadata.
3. Install that exact ZIP beside the certified released Booster generation
   exposing **Portability API 6 and Admin Interaction API 3**, with no add-on
   Logging API, in an isolated disposable single-site WordPress installation.
   For Bitbucket coverage, also install the compatible released RAN Booster
   for Bitbucket Cloud add-on.
4. Exercise inactive and active WP Pusher, missing installation, unsupported schema or malformed records, unsupported
   providers, public/private plugin and theme rows, public Bitbucket adoption,
   private Bitbucket adoption with an existing replacement Booster credential
   profile, Bitbucket with the add-on missing or incompatible, missing
   `install_*`/`update_*` adoption capabilities, stale review/apply data,
   conflicting managed targets, and both plugin load orders. Confirm GitLab rows
   remain visible as unsupported with no adoption action.
5. Confirm every adopted target is freshly verified and Disabled while its WP
   Pusher source row remains unchanged, transitions to **Already managed by
   Booster** with a **Settings** link, and suppresses the Overview migration
   prompt once every retained package is managed. Verify the completion advisory
   links to Installed Plugins and the WP Pusher dashboard, describes
   WP Pusher-owned uninstall, and leaves WP Pusher settings, retained package
   rows, plugin files, and remote webhooks untouched.
6. Keep the evidence private when it contains repository/site identity or
   credentials; the release-PR record should contain only the safe result,
   exact public candidate/archive identities, and a reference to retained
   private evidence where needed.

For the canonical Release Please branch, both PR and dispatched Quality validate
release-only changes against the PR's actual base SHA and exact head SHA, not the
candidate's immediate parent or a merge base. Dispatch resolves one open,
same-repository, bot-owned proposal targeting `main` and rejects a changed head
or missing/ambiguous identity. PR runs use their event's base/head snapshot. A
base that has advanced incompatibly requires a refreshed candidate; no missing
base changes are hidden by selecting an older ancestor.

The final delta must contain exactly the four generated release files, with
consistent versions, version-only package/bootstrap changes and preserved
changelog history. Commit count and parent geometry do not establish those
properties and are not constrained. Full Quality, archive coverage, certified
Core and the installed-site gate above remain required; this check does not
create a reduced qualification lane or a second release lifecycle.

The operator-only lane under `tests/installed-candidate/` remains supporting
historical/partial evidence. Its current driver is deliberately bound to the
beta.7 proof corpus and **does not by itself satisfy items 3–5 for a new candidate**.
It must not be represented as fresh installed-site qualification.

## Shared Profile B lifecycle

The repository's `Quality` workflow is read-only release evidence.

For pull requests, pushes to `main`, and trusted exact-head
`workflow_dispatch` qualification, Quality:

1. checks out the exact event SHA with persisted credentials disabled;
2. builds and verifies the runtime archive once from that exact SHA;
3. records the ZIP SHA-256 and product metadata;
4. verifies the certified Core tag/commit provenance and, for a
   release candidate, requires compatibility against that immutable Core;
5. uploads the run-bound artifact
   `ran-booster-wp-pusher-migrator-runtime-<run-id>-<attempt>`.

The run-bound artifact contains the ZIP, its portable checksum, the richer
repository-local release metadata used by Quality, and the small shared
`ran-profile-b-promotion.json` manifest.

The promotion manifest deliberately lists only the public GitHub Release assets:

- `ran-booster-wp-pusher-migrator-<version>.zip`;
- `ran-booster-wp-pusher-migrator-<version>.zip.sha256`.

The richer product JSON remains Quality evidence and is not part of the public
release asset contract.

After an exact successful `main` Quality run, the repository's thin release
caller invokes the pinned organization Profile B reusable workflow. The shared
workflow:

1. authenticates the exact successful `main` Quality revision;
2. runs Release Please without recomputing version semantics;
3. dispatches the existing inputless Quality workflow at an exact Release
   Please candidate head when GitHub's automatic token suppresses the normal
   pull-request event;
4. requires Release Please's exact draft/tag identity for a merged release;
5. downloads the exact triggering Quality artifact by run ID and attempt;
6. verifies the promotion manifest and SHA-256 of every declared public asset;
7. uploads only missing exact assets and fails closed on any conflict;
8. publishes only after the tested assets are attached;
9. requires exact tag target, asset digests, published state, and GitHub
   `immutable == true` readback.

GitHub immutable releases are an owner-managed organization production
constraint. The release workflow does not receive a standing administration
token merely to re-read that setting. If the platform control is changed, that
is an organization settings defect, not permission for this repository to fall
back to mutable release recovery.

The release workflow never rebuilds substitute bytes, uses `--clobber`,
replaces assets on an existing published release, or maintains a separate
Release Please label/candidate state machine.

## Recovery

Published production releases are immutable.

If a release artifact or build is wrong:

```text
fix source/build
→ fresh qualification
→ new version/tag
→ new immutable release
```

Do not rebuild or replace bytes under an existing published version.

GitHub's generated source archives are not installable plugin packages. This
repository does not publish to WordPress.org, deploy a site, delete WP Pusher,
or contact a provider.
