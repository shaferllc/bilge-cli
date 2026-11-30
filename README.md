# Bilge CLI

Terminal client for [Bilge](https://bilge.sh) error tracking. It calls the Bilge **`/api/v1/*`** REST API with a Sanctum personal access token.

**Free dashboard:** [Create a free Starter account](https://bilge.sh/register) (no credit card) if you need a project and API token first — then run `bilge login` with a **Personal API token** from Profile.

## Install

From this monorepo or any Laravel app:

```bash
composer require --dev bilgesh/cli
./vendor/bin/bilge list
```

Or global:

```bash
composer global require bilgesh/cli
# ensure `composer global config bin-dir --absolute` is on your PATH
bilge --version
```

## Auth

```bash
bilge login
# Base URL: https://your-bilge-host  (no trailing slash)
# Token: create in the app (Sanctum personal access token)

bilge logout
```

Overrides: `--base-url`, `--token`, or env `BILGE_BASE_URL` / `BILGE_API_TOKEN`.

## Ship logs (project API key)

`ship-logs` sends **plain-text lines** to `POST /api/ingest/log` using the **project ingest API key** from Bilge (**not** the Sanctum token above). Use it to forward nginx, Apache, syslog, or any line-oriented log.

**Install** the same way as the rest of the CLI (`composer require bilgesh/cli` globally or in your app).

```bash
# Example: follow nginx access log (batch 100 lines per request)
export BILGE_BASE_URL="https://your-bilge-host"
export BILGE_PROJECT_API_KEY="your_project_api_key_from_settings"
tail -F /var/log/nginx/access.log | bilge ship-logs --source=nginx.access

# One-shot file
bilge ship-logs -f /var/log/apache2/error.log --source=apache.error

# Verify payload shape without POSTing
bilge ship-logs -f ./sample.log --dry-run
```

Options: `--batch-size` (1–200, default 100), `--path` (default `/api/ingest/log`), `--file`/`-f` (`-` = stdin). Env aliases for the key: `BILGE_INGEST_API_KEY`.

**systemd** (runs under a dedicated user; tighten `chmod` on the unit file if you embed the key, or use `EnvironmentFile=`):

```ini
[Service]
ExecStart=/bin/sh -c 'tail -F -n0 /var/log/nginx/access.log | /usr/local/bin/bilge ship-logs --source=nginx.access'
Environment=BILGE_BASE_URL=https://bilge.example.com
Environment=BILGE_PROJECT_API_KEY=...
Restart=always
```

For **structured application logs** (level, message, attributes), POST JSON from your app or use a log forwarder (Vector, Fluent Bit) that maps fields to `POST /api/ingest/log` — see your Bilge host `/docs/ingest#logs`.

## Output

- Default: tables / short summaries.
- `--json` or `--yaml` for automation.

## Commands

Run `bilge list` for the full set. Highlights:

| Command | Notes |
|--------|--------|
| `get-authenticated-user` (`me`) | User, orgs, teams |
| `list-projects` | `--organization-id`, pagination |
| `create-project` | `--organization-id`, `--name`, optional `--team-ids` |
| `get-project` | `--project-id` |
| `list-project-errors` | Grouped errors; `--filter-status` or `--status`; `--page-number`, `--page-size` |
| `get-project-error-count` | Distinct groups |
| `get-project-error-occurrence-count` | Raw events; `--from` / `--to` or `--time` |
| `list-error-occurrences` | `--error-id` (representative event id) |
| `get-error-occurrence` | `--occurrence-id` |
| `resolve-error`, `open-error` (`unresolve-error`), `ignore-error`, `snooze-error`, `unsnooze-error` | `--error-id` |
| `ship-logs` | Forward **lines** to log ingest (**project API key**); see [Ship logs](#ship-logs-project-api-key) |

| `deploy` | Create a release / mark a deploy (**personal access token**, see below): `--release`, `--environment`, `--commit-sha`, `--commit-range`, `--dry-run` |
| `upload-sourcemaps` | Upload `.map` files under a path (**personal access token**, see below): `--release`, `--url-prefix`, `--dry-run` |

### Breaking change in 1.2.0: `deploy` and `upload-sourcemaps` need a personal access token

The project API key is public (it ships in browser bundles as the DSN key), so Bilge no longer accepts it for source-map or deploy uploads. Create a personal access token with the **write** ability (Settings → API tokens) and name the project:

```bash
export BILGE_BASE_URL="https://your-bilge-host"
export BILGE_API_TOKEN="<personal access token with write>"   # replaces BILGE_PROJECT_API_KEY
export BILGE_PROJECT="my-project"                              # project id or slug; or --project
bilge upload-sourcemaps ./dist --release="$GIT_SHA"
bilge deploy --release="$GIT_SHA" --environment=production
```

`--token` / `--project` override the env vars; `--api-key` and `BILGE_PROJECT_API_KEY` are gone for these two commands (`ship-logs` still uses the project key). The GitHub Action's `api-token` input is now this token and `project` is required.

CI recipes (GitHub Action in `action/action.yml`, GitLab, Bitbucket, CircleCI, shell): see **Releases in CI** in the docs.

Performance monitoring commands (`get-monitoring-summary`, …) are **stubs** until Bilge exposes an API.

`delete-project` explains that deletion is only in the web UI for now.

## Agent skill

Portable instructions for AI agents (Cursor, etc.): run `bilge install-skill` or copy `packages/bilge-cli/resources/agent-skill.md` into your agent skills folder.

- **In the Bilge repo:** `.cursor/skills/bilge-cli/SKILL.md` is kept in sync with the CLI bundle (`packages/bilge-cli/resources/agent-skill.md`).
- **Other checkouts:** run `bilge install-skill` (default output `.cursor/skills/bilge-cli/SKILL.md`, override with `-o`).

## Develop

```bash
cd packages/bilge-cli && composer install && ./vendor/bin/phpunit
```
