<div align="center">

<img src="public/images/logo-256.png" width="140" alt="ScheduleGuard logo">

# ScheduleGuard

**Schedule blocks, not exceptions. AdGuard Home, on your clock.**

[AdGuard Home](https://github.com/AdguardTeam/AdGuardHome) schedules when to *allow* blocked services. ScheduleGuard flips that: services stay available and are **blocked** during the hours you choose — for example, social media blocked during work hours, Mon–Fri 09:00–17:00, and available the rest of the time. AdGuard Home's built-in scheduling doesn't fit that pattern well; ScheduleGuard drives one or many AdGuard Home instances through their API, with a clean web UI and no agent to install.

![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-7.4-000000?logo=symfony&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vue.js&logoColor=white)
[![Docker](https://img.shields.io/badge/Docker-ghcr.io%2Fchazzbg%2Fscheduleguard-2496ED?logo=docker&logoColor=white)](https://github.com/chazzbg/scheduleguard/pkgs/container/scheduleguard)
[![Tests](https://github.com/chazzbg/scheduleguard/actions/workflows/docker-publish.yml/badge.svg)](https://github.com/chazzbg/scheduleguard/actions/workflows/docker-publish.yml)

</div>

## Features

- **Time-based rules** — pick days of the week and block/unblock times (in `APP_TZ`).
- **Global or per-client** — block services for every device or only selected clients.
- **Multiple servers** — one rule can target several AdGuard Home servers.
- **Quiet hours made easy** — e.g. block social media Mon–Fri 09:00–17:00, unblocked otherwise.
- **History** — see every action applied, when, and to which rule.
- **Enable/disable toggle** — pause a rule without deleting it.

## Screenshots

![Rules and servers](docs/screenshots/rules.png)
![Rule editor](docs/screenshots/rule-editor.png)
![History](docs/screenshots/history.png)

## Quick start

```bash
docker run -d --name scheduleguard \
  -p 8080:8080 \
  -v scheduleguard_data:/data \
  ghcr.io/chazzbg/scheduleguard
```

Or with Docker Compose:

```yaml
services:
  scheduleguard:
    image: ghcr.io/chazzbg/scheduleguard
    ports:
      - "8080:8080"
    volumes:
      - scheduleguard_data:/data
    environment:
      APP_TZ: Europe/Sofia

volumes:
  scheduleguard_data:
```

Open **http://localhost:8080**, add your AdGuard Home server (URL + admin credentials), then create a rule.

## Environment variables

| Variable | Required | Default | Description |
|----------|----------|---------|-------------|
| `APP_TZ` | no | `UTC` | Timezone used to evaluate schedules. |
| `APP_SECRET` | no | auto-generated | Symfony app secret. Persisted to `/data/.secret` if unset. |
| `DATABASE_FILE` | no | `/data/data.db` | SQLite database path. |
| `APP_ENV` | no | `prod` | Symfony environment (`dev` for development). |

## Development

Prerequisites: Docker with Compose.

```bash
docker compose up --build
```

| Service | URL | Purpose |
|---------|-----|---------|
| backend | http://localhost:8080 | Symfony + RoadRunner app and `/api/*` |
| frontend | http://localhost:8081 | Encore dev server (assets + HMR only) |

Open **8080**, not 8081. Source changes hot-reload; SQLite lives in `var/data.db`.

```bash
docker compose exec backend php bin/console app:run-schedule              # run scheduler once
docker compose exec backend php bin/console app:run-schedule --force-block
docker compose exec backend php vendor/bin/phpunit                        # run tests
docker compose down -v                                                    # stop and wipe all data
```

**Stack:** Symfony 7.4 + RoadRunner 3 + Doctrine (SQLite), Vue 3 + Pinia + Vue Router, built with Webpack Encore.

Production build:

```bash
docker build -t scheduleguard .
```

See [STYLE.md](STYLE.md) for the UI guidelines.

## AI disclosure

ScheduleGuard was started and built without AI. AI tools were used later to help prepare it for public release — docs, UI polish, packaging, and bug fixes.
