# AdGuard Home Schedule

Symfony 6.1 + RoadRunner backend, Vue 3 + Pinia + Vue Router frontend built with
Symfony Webpack Encore. Data is stored in SQLite.

## Development with Docker

Prerequisites: Docker with Docker Compose.

```bash
docker compose up --build
```

The first run builds the backend dev image and installs the frontend packages into
a Docker volume, so it takes a little while. Later runs only need
`docker compose up`. Add `-d` to run in the background.

| Service  | URL                        | What it is                                              |
|----------|----------------------------|---------------------------------------------------------|
| backend  | http://localhost:8080      | Symfony / RoadRunner (HTML + `/api/*`)                  |
| frontend | http://localhost:8081      | Encore webpack dev-server (JS/CSS assets + HMR only)    |

Open **http://localhost:8080**, not 8081. The backend renders the Twig shell;
the dev-server compiles the frontend in memory, writes
`public/build/entrypoints.json` and `manifest.json`, and Twig's
`encore_entry_*` tags load the JS/CSS from `http://localhost:8081`.

How it fits together:

- **backend** (`Dockerfile.dev`): PHP 8.1 with dev Composer packages and
  RoadRunner. The project is bind-mounted at `/app`; the existing
  `entrypoint.sh` generates `APP_SECRET`, creates/updates the SQLite database,
  then RoadRunner runs with `.rr.dev.yaml`. Changes to `.php`, `.yaml` and
  `.twig` files reload automatically. SQLite lives in the Docker volume `data`
  at `/data/data.db`.
- **frontend** (`node:22-alpine`): runs `yarn dev-server` (`encore dev-server`
  on port 8081, with `node_modules` in a Docker volume). Vue/SCSS/JS changes
  hot-reload in the browser. Frontend source is in `assets/`, entry point is
  `assets/app.js`, config is `webpack.config.js`, scripts are in `package.json`.
- Compose sets `APP_ENV=dev`, `APP_TZ=Europe/Sofia` and
  `DATABASE_FILE=/data/data.db`, so a host `.env` is not required for Docker.

Useful commands:

```bash
docker compose logs -f backend      # or frontend, or omit the service
docker compose down                 # stop, keep database and volumes
docker compose down -v              # stop and wipe SQLite data + secrets
docker compose exec backend php bin/console about
docker compose exec backend php bin/console app:run-schedule   # run scheduler once
docker compose run --rm frontend yarn add <package>
docker compose restart frontend     # after changing package.json / yarn.lock
docker compose up --build           # after changing Dockerfile.dev
```

Notes:

- The dev containers run as root, so files they generate on the bind mount
  (`public/build/`, `public/bundles/`, `var/`) can be owned by root on the host.
- The dev-server advertises `localhost:8081`; keep the frontend port mapping
  `8081:8081` unless you also update `--public` in `docker-compose.yml`.
- The scheduler loop is part of the production `.rr.yaml`, not `.rr.dev.yaml`;
  in development run `app:run-schedule` manually as shown above when needed.

## Production image

`Dockerfile` is the production build (compiled frontend, `--no-dev` Composer
packages, RoadRunner with `.rr.yaml`):

```bash
docker build -t adguardhome-schedule .
docker run -d -p 8090:8080 -v adguard_data:/data adguardhome-schedule
```

Do not bind-mount the source directory over `/app` when running this image:
it hides the image's dev-free `vendor/` and built `public/build/`, which makes
the app fail with a missing `public/build/entrypoints.json`.
