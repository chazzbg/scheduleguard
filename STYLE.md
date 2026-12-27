# ScheduleGuard UI Style Guide

Applies to the Vue 3 SPA in `assets/js` and `assets/styles/app.scss`.
Stack: Bootstrap 5.3 (Sass source) + Bootstrap Icons, no CSS framework beyond that.

## Design tokens

Set as Sass variables before `bootstrap/scss/variables` in `assets/styles/app.scss`
(so Bootstrap components inherit them): `$primary`, `$body-bg`, `$headings-color`,
`$headings-font-weight`, `$font-family-sans-serif`, `$border-radius*`.

| Token | Value | Role |
|-------|-------|------|
| Primary | `#4F46E5` (indigo) | Buttons, active states, links, focus |
| Background | `#F5F7FB` (ice white) | Page background (`$body-bg`) |
| Heading / wordmark | `#0F172A` (deep slate navy) | `h1–h6`, `.h1–.h6`, navbar brand |
| Surfaces | `#fff` | Cards, navbar, tiles, pills |
| Borders | Bootstrap `--bs-border-color` | All outlines |
| Subtle fills | `--bs-tertiary-bg` | Icon tiles, chips, code blocks |
| Selected fill | `--bs-primary-bg-subtle` + 1px indigo border | Picked pills |
| Card shadow | `0 1px 2px rgba(16,24,40,.05), 0 1px 3px rgba(16,24,40,.06)` | `.card` globally |

Use Bootstrap CSS variables (`var(--bs-primary)`, `var(--bs-border-color)`,
`var(--bs-secondary-color)`, `var(--bs-tertiary-bg)`, `var(--bs-success/danger)`)
in new CSS instead of re-declaring hex values.

## Typography

- Font: **Inter** (loaded from Google Fonts in `templates/base.html.twig`, weights 400/500/600/700, system fallback stack). An offline install falls back to `system-ui`.
- Body: 400. Headings: 700, color `#0F172A`.
- Use `fw-semibold` for emphasis inside cards/tiles; avoid inventing new weights.
- Times/dates in lists use `.sg-tabular` (`font-variant-numeric: tabular-nums`).
- Section labels use `.sg-section-label` (uppercase, `.75rem`, 600, muted, letter-spaced).

## Layout conventions

- Pages live in a `.row` with a centred `col-12 col-md-9/10 col-lg-9 mx-auto py-4` column; homepage is `row g-4 py-4` with a 3/9 split.
- Navbar: `.navbar-sg.sticky-top` (surface, bottom border, shield logo (`public/images/logo-*.png`) + bold brand; theme toggle and History are `btn-sm btn-light border`).
- Cards use the shared `.card` shadow, `p-4` body for forms, `p-3` for list rows.
- Form pages start with a muted back `<router-link>` (`← Servers` / `← Rules`), then `h1.h3.fw-bold`; add forms keep the title row (RuleForm puts an Enabled switch on the right).
- Forms use plain `<label class="form-label fw-semibold">` above inputs — **do not** use `form-floating`.
- Footer actions: muted `btn btn-link text-decoration-none` Cancel on the left, single `btn btn-primary px-4` Save on the right.

## Button rules

- One solid `btn-primary` per screen (the main save / add action).
- Secondary actions: `btn-light border`. Destructive: `btn-light border text-danger` or dropdown item.
- Icon-only buttons need `title` and `aria-label`.
- Bootstrap icon markup must include both classes: `<i class="bi bi-pencil-square"></i>` (missing `bi` renders nothing).
- Text links used as actions: `btn btn-sm btn-link text-body-secondary text-decoration-none py-0`.

## Components (`assets/styles/app.scss`)

### Service icon — `components/ServiceIcon.vue`
Takes only `id` (resolves name/SVG from the Pinia service store) and optional `size="sm|md|lg"`.
Renders a rounded `--bs-tertiary-bg` tile with SVG inside, `role="img"` + `aria-label`.
Never call `atob` or pass base64 icons from callers.
```vue
<service-icon :id="service" size="sm" />
```

### Chips / pills (display only)
- `.sg-chip` — service pill with a small `<service-icon>` + name.
- `.sg-badge-chip` — neutral rounded pill for clients, servers, `Global`.

### Day indicators
- `.sg-day` / `.sg-day-on` — 1.75rem circle, outline when off, solid indigo when on; used on homepage rule cards (single-letter, `title` = short day name).

### Multi-select controls (input `btn-check` + sibling label)
- `.sg-toggle` — round day toggle chips in RuleForm (`Mon` on `sm+`, initial on mobile); checked via `.btn-check:checked + .sg-toggle`.
- `.sg-pick` — compact wrapping pill for clients/services/servers in RuleForm. Checked state: tinted background, 1px indigo border, `.sg-pick-check` icon revealed. Service icons inside picks shrink to a borderless 20px.
- `.sg-pick-check` is hidden by default; rely on the sibling selector, don't toggle it in JS.
- `.sg-filter` (wrapper) + `.sg-filter-clear` — inline filter input with an `×` clear button shown only when non-empty. Filtering must never drop existing `v-model` selections. Use `type="search"` (the native WebKit cross is hidden).

### Toast — `store/toast.js`
Store with `notify(message, type = 'success')` and `dismiss(id)`; toasts auto-dismiss after 3s. Container lives in `App.vue` (`.sg-toast-stack`). Use `type: 'danger'` for failures.

### Other helpers
- `.sg-add-tile` — full-width dashed `+ Add server` link/button.
- `.sg-summary` — white bordered info line (RuleForm live summary).
- `.sg-status-dot` + `.sg-status-ok` / `.sg-status-bad` — 0.5rem status dot (History).
- `.sg-disabled` — `opacity: .6` for paused rule cards.

## Page patterns

- **Home** (`pages/Home.vue`, `components/Servers.vue`, `components/Rules.vue`):
  sidebar of server rows (icon tile, name, host, icon-only edit/delete) + dashed add tile; rules feed with `blockAt → unblockAt`, day dots, Paused badge, service chips, client/server pills, `btn-group` Edit + dropdown (Block now / Unblock now / Delete).
- **Server form**: Connection section → Security & credentials (grouped switches; "Skip certificate verification" only shown when HTTPS is enabled; Username/Password 2-col).
- **Rule form**: Schedule card (datepickers side by side + `.sg-toggle` days) → Scope card (clients pick pills + filter, services pick pills + filter with Select all/Unselect all, servers pick pills) → `.sg-summary` → footer. On create, if exactly one server exists, preselect it after load.
- **History**: uppercase day header with run count, card list rows: tabular time column, status dot + Block/Unblock badge, service chips, client/server pills, error alert, `<details>` JSON in `bg-body-tertiary`; centred `Load more (N remaining)`.

## Guardrails for agents

- Read `assets/styles/app.scss` before adding CSS; reuse `.sg-*` helpers and Bootstrap utilities before writing new classes.
- No new dependencies for styling. Bootstrap 5.3 + Bootstrap Icons only.
- Keep existing `v-model` bindings/values intact when restructuring markup; put validation errors in `.invalid-feedback` / `text-danger small`, never always-visible empty divs.
- Light and dark themes use Bootstrap `data-bs-theme` on `<html>`. Surfaces use `--sg-surface` and card shadows `--sg-card-shadow` (defined per theme in `app.scss`); do not hard-code `#fff` in new components. `assets/js/theme.js` defaults to `System` (follows `prefers-color-scheme` live); the navbar dropdown selects System / Light / Dark and stores the choice in `localStorage['sg-theme']`.
- After UI changes run `npm run dev` (webpack Encore). Sass deprecation warnings for Bootstrap's `@import` are silenced in `webpack.config.js` — leave that config alone.
- Verify the page in a browser before calling a UI change done; this repo has no frontend tests.
