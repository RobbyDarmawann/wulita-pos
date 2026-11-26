---
name: wulita-pos-development
description: Governs how to develop the Wulita Handmade point-of-sale (POS) system — working rules, allowed libraries, security, anti-AI-slop UI/UX, and modular code — and must be used on every coding, UI design, refactoring, and review task in this project.
---

# Wulita Handmade POS — Development Rules

These rules apply to EVERY session in the Wulita Handmade point-of-sale (POS) project: coding, UI design, refactoring, and review. Read all of them before writing the first line of code. Every rule is mandatory; a single violation means the task is not finished.

## Project context (fixed)

- Point-of-sale (POS) system for the Wulita Handmade craft micro-business (UMKM), a physical shop in Gorontalo.
- Stack: PHP 8.3+, the latest stable Laravel, Livewire, Tailwind CSS 4, MySQL, Vite.
- There is one developer, who must be able to read, understand, and explain ALL generated code during a presentation. Code that cannot be explained in one sentence per file is too complex: simplify it.
- Application UI language: Indonesian. Code names (class, method, column, file, route) and technical terms stay in English.
- This file is written in English. Indonesian appears only inside quoted examples of user-facing text (UI labels, error and validation messages, empty states) and in application code comments, which stay Indonesian (P6).
- Do not invent features beyond the task of the current session.

## How to use this skill

1. The rules of Section 1 (P1–P10) and Section 3 (K1–K18) have codes. Cite the code when reporting, e.g. "violates K9".
2. If a task demands violating a rule here, or two rules conflict: stop, explain the conflict in two sentences, then wait for the developer's decision. Do not choose silently.
3. If your own measurement differs from a fact written in this skill (package version, API behavior, contrast ratio): report the difference and the evidence. Do not silently follow either side. This skill can be wrong; the repeatable measurement wins.
4. The tag `[Verified 2026-11-17]` marks a fact that was checked against official sources on that date. Tagged facts can go stale: repeat the check with the command in the "How to re-check" column before basing a major decision on them.

## Reference versions `[Verified 2026-11-17]`

| Component | Fact | Consequence for the project | How to re-check |
|---|---|---|---|
| Laravel | Laravel 13 was released on 17 March 2026; minimum PHP 8.3 (supports 8.3–8.5) | `composer.json` must require `"php": "^8.3"` | `php artisan --version` |
| Livewire | Livewire 4 has been the stable release since January 2026; Laravel 13 support since v4.2.0; the default `make:livewire` of v4 creates a Single File Component prefixed with a lightning emoji | components must be class-based (Section 6); Alpine is already bundled | `composer show livewire/livewire` |
| Tailwind CSS | 4.x series (4.3.5 when verified); configuration lives in CSS (`@theme`), with no `tailwind.config.js`; the default palette uses OKLCH, so its hex values differ from the v3 palette | tokens and palette reset (Section 4A) | `npm ls tailwindcss` |
| maatwebsite/excel | the current series is 4.x (4.0.7, released 17 November 2026); it supports `illuminate/support` ^12 or ^13 and uses PhpSpreadsheet ^5; the 3.1 series is legacy `[Verified 2026-11-19]` | allowed (Section 2); the `WithCustomValueBinder` API that K17 relies on still exists in 4.x | `composer show maatwebsite/excel` |
| simple-qrcode | last stable release 4.2.0 (8 February 2021); requires `ext-gd`; depends on `bacon/bacon-qr-code` ^2.0 | allowed with conditions (Section 2) | `composer show simplesoftwareio/simple-qrcode` |
| html5-qrcode | last release 2.3.8 (2023); the project is in maintenance mode | allowed with conditions (Section 2) | `npm view html5-qrcode time.modified version` |
| Chart.js | 4.x series (latest release 4.6.1) `[Verified 2026-11-19]` | selective imports (Section 2) | `npm ls chart.js` |

---

## SECTION 1 — GENERAL RULES

### P1. Do only the task requested in this session

- Do not add features, pages, tables, columns, or packages beyond the task without the developer's permission.
- Findings outside the task (bugs, ugly code, improvement ideas) are written in the "Findings outside the task" part of the final report and are NOT acted on.
- Do not refactor unless asked. The only exception: splitting a file so that the size limits of Section 6 are met.
- Check: `git diff --stat` lists only files that appear in the file plan (P2).

### P2. File plan before code

Before writing code, write a plan: one line per file containing the file name + its responsibility in ONE sentence.

```
File plan:
- app/Actions/DecreaseStock.php — decreases one product's stock inside a transaction with lockForUpdate.
- app/Policies/ProductPolicy.php — decides which roles may modify a product.
```

- Every new Service/Action includes a one-sentence reason why it needs to exist (the DRY rule, Section 6).
- If it turns out that files outside the plan must be created or changed: stop, update the plan, report it, then continue.
- Check: the file list in `git status --short` equals the list in the plan.

### P3. Do not change the behavior of features that already work without reporting the risk

- Before changing, report: (a) the old behavior, (b) the new behavior, (c) who or what is affected (screens, roles, data), (d) how to undo it (revert the commit or roll back the migration).
- If the change touches money, stock, or data that is already stored: wait for the developer's approval before writing the code.
- Renaming a column, table, route, event, or component property that is used elsewhere counts as changing behavior.
- Check: `git diff` on old files contains only the lines the task actually needs.

### P4. Evidence, not claims

- Do not write "done", "works", or "passes" without evidence.
- Evidence = a command that was actually run + its real result (an output excerpt or the pass/fail count). Standard commands:

```
vendor/bin/pint --dirty            fixes code style on the files you changed
vendor/bin/pint --dirty --test     proves the code style is clean (exit code 0)
php artisan test                   runs the PHPUnit tests
npm run build                      builds the Vite assets
php artisan migrate                local database only (see P10)
```

- A failed result is reported as it is, together with the suspected cause. Do not delete failing tests, loosen assertions, or invent numbers to make results look like a pass.
- Whatever was not run is written exactly as "not tested" + the reason, e.g. "not tested — the MySQL database for tests is not available in this session".

### P5. The final report must have this format

```
FINAL REPORT
1. Files created: <list of paths>
2. Files changed: <list of paths>
3. Summary of changes per file:
   - <path> — <what changed and why, one sentence>
4. Command evidence: <command + real result, P4 format>
5. Section 7 checklist: <item by item>
6. Findings outside the task (not acted on): <list or "none">
7. Manual test steps for the developer:
   1. <logged-in role + URL + action> -> <result that must be visible>
   2. ...
```

- Manual test steps are written as an action + an observable result, and include at least one DENIED-path step (e.g. log in as another role, then open a forbidden page).

### P6. Code comments: WHY, not WHAT

- Comments only explain WHY (a business reason, a security reason, or an oddity that is not visible from the code). They are short (at most 2 lines) and written in Indonesian.
- Forbidden: dead code, commented-out code blocks, leftover TODO/FIXME, and comments that merely repeat a method name.

```php
// Kunci baris lebih dulu agar dua kasir tidak menjual stok terakhir yang sama.
$products = Product::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
```

- Check: `grep -rnE "TODO|FIXME|XXX" app resources routes database tests` returns nothing. Read the diff: no comment line contains code.

### P7. PSR-12 and Laravel Pint

- Follow PSR-12. The repo must have a `pint.json` containing `{ "preset": "psr12" }`. `[Verified 2026-11-17]` Pint's default preset is `laravel`, not `psr12`; without this file the code is not checked against PSR-12.
- Before declaring done, run `vendor/bin/pint --dirty`, then `vendor/bin/pint --dirty --test`, and report the result (P4). Use `--dirty` so that Pint does not touch files outside the task (P1).
- Pint does not format Blade by default. Do not enable `--blade` or the `Pint/laravel_blade` rule without permission, because it changes many files at once.
- Check: `vendor/bin/pint --dirty --test` exits with code 0.

### P8. Commits

- Conventional commit message format, English, imperative, lowercase, first line at most 72 characters. Allowed types: `feat:`, `fix:`, `refactor:`, `style:`, `chore:` (a scope in parentheses is allowed, e.g. `feat(cashier): add stock check`).
- One logical commit per stage: code, tests, and migrations that form one change go into one commit. Do not mix a feature and a refactor in one commit. Do not use messages like "update", "wip", or "fix bug".
- Do not commit `.env`, `vendor/`, `node_modules/`, or uploaded files (the contents of `storage/app/public/` and `public/storage`). `.env.example` is allowed, without secret values.
- Check before committing (all three must print nothing):

```
git log -1 --format=%s | grep -vE '^(feat|fix|refactor|style|chore)(\([a-z0-9-]+\))?: [a-z0-9]'
git ls-files | grep -E '^(\.env$|vendor/|node_modules/|public/storage)'
git ls-files storage/app/public | grep -v '\.gitignore$'
```

### P9. Verify, do not guess

- Technical facts that can change (package versions, method signatures, config names, API behavior) are verified from sources that can be checked: `composer show`, `php artisan about`, `php artisan route:list`, and the official documentation of the installed version. Not from memory.
- If something cannot be verified in this session: write "not verified" in the report, and tell the developer before writing code that depends on that fact.

### P10. Destructive operations

- Do not run `migrate:fresh`, `migrate:refresh`, `db:wipe`, `DROP`, `TRUNCATE`, or a mass `DELETE` on any database other than the local/test database without explicit permission.
- Before running any migration command, read `DB_DATABASE` in `.env` and state the database name used in the report.
- A migration that changes or drops a column containing data must be reported first (P3), and the developer must be asked to make sure a data backup exists.

---

## SECTION 2 — ALLOWED LIBRARIES

Basic rule: a library that is not listed in the ALLOWED or CONDITIONAL table is treated as FORBIDDEN until the developer approves it through the procedure at the end of this section. Dependencies from the Laravel skeleton that are already in `composer.json` and `package.json` when the project is created do not count as new additions. The project is created from the Laravel skeleton WITHOUT a starter kit; Livewire is installed as a separate package.

### ALLOWED without new permission

| Library | Only for |
|---|---|
| `laravel/framework` latest stable version | application core |
| `livewire/livewire` including its bundled Alpine.js (do not install Alpine separately) | all interactive screens |
| `tailwindcss` 4 + `@tailwindcss/vite` + `laravel-vite-plugin` (+ `vite`, the peer dependency of that plugin) | styling and asset build |
| `maatwebsite/excel` | only exporting reports to Excel (forbidden for import) |
| `simplesoftwareio/simple-qrcode` | only generating QR Codes, SVG output |
| Built-in Laravel features: Eloquent, Blade, Validation, Policy/Gate, Middleware, DB Transaction, Storage, Carbon, Hash | must be tried first before looking for an outside library |
| Development only: `laravel/pint`, `phpunit/phpunit`, `fakerphp/faker` | code formatting, tests, and test data; only in `require-dev` |

Usage rules for the table above:

- Alpine: do not run `npm install alpinejs`, do not `import Alpine from 'alpinejs'`, and do not add an Alpine `<script>` tag from a CDN. `[Verified 2026-11-17]` Livewire 4 already bundles Alpine; a second installation produces two Alpine instances. Check: `grep -rniE "alpinejs" package.json resources` returns nothing.
- The three development packages may only be in `require-dev`. Check: the `require` section of `composer.json` does not contain `laravel/pint`, `phpunit/phpunit`, or `fakerphp/faker`.
- Livewire is used with class-based components; the rules are in Section 6.

### CONDITIONAL — loaded only on the pages that need them

| Library | Only for |
|---|---|
| `chart.js` | only charts on the dashboard |
| `html5-qrcode` | only the QR scanning page, and the manual input path must still work without it |

Chart.js conditions:

1. The module `resources/js/modules/dashboard-chart.js` is loaded only in the dashboard view through `@vite('resources/js/modules/dashboard-chart.js')` and is registered in `input` in `vite.config.js`. Do not load it from `app.js` or from a layout.
2. Selective imports: `import { Chart, BarController, BarElement, CategoryScale, LinearScale, Tooltip } from 'chart.js'`, then `Chart.register(...)`. Do not use `chart.js/auto`, because it disables tree-shaking. `[Verified 2026-11-17]`
3. Colors are read from the CSS variable tokens (Section 4A), not written as hex in JavaScript. Set `options.animation.duration` to at most 200, because the Chart.js default (1000 ms) violates the animation limit of Section 4B.
4. The `<canvas>` wrapper uses `wire:ignore` so that Livewire does not break the chart on re-render.
5. Money amounts on the axis and in tooltips are formatted through the `format-rupiah.js` module (Section 4C).

html5-qrcode conditions:

1. The module `resources/js/modules/qr-scanner.js` is loaded only on the scanning page through `@vite(...)` and is registered in `input` in `vite.config.js`. The scanner container uses `wire:ignore`.
2. Manual input (a code field + a "Cari" button) is ALWAYS shown and works even if the script fails to load, camera permission is denied, or the device has no camera. Test: disable JavaScript or deny camera permission; manual input can still be used.
3. The camera is activated only when `window.isSecureContext` is `true` (HTTPS or localhost), because `getUserMedia` is only available in a secure context. Otherwise, show "Kamera hanya bisa dipakai lewat HTTPS. Ketik kode secara manual." and focus the manual input.
4. The scan result is user input: it is sent to the server and validated, authorized, and throttled like any other input (K3, K12).
5. `[Verified 2026-11-17]` This project is in maintenance mode (last release 2.3.8) and is known to fail at scanning QR codes with inverted colors or no border. Therefore a printed QR MUST be black on white with enough margin: not a brand color, not inverted. Test with a real phone before declaring done.

### FORBIDDEN without the developer's explicit permission

| Library | Scope of the ban |
|---|---|
| jQuery | including plugins that depend on it |
| Bootstrap, AdminLTE, and any ready-made admin template | including ready-made themes and dashboards |
| Filament, Jetstream, Breeze, Fortify | including any official Laravel starter kit. `[Verified 2026-11-17]` The starter kits use Fortify, and the Livewire kit uses Flux UI |
| Flux UI (`livewire/flux`) | ready-made UI components; use the self-built `x-ui.*` components (Section 4D) |
| Inertia, Vue, React, or any SPA framework | for the application core |
| Any payment gateway package | no exceptions |
| Any WhatsApp / notification / chat package | no exceptions |
| SweetAlert and similar decorative popup libraries | use `x-ui.confirm-modal`; the browser's native `alert()` and `confirm()` are also forbidden |
| Icon libraries other than the inline SVG defined in the UI section | including Font Awesome, Bootstrap Icons, blade-heroicons, and the npm package lucide; copy the SVG markup per icon, do not install the package |
| Laravel translation packages (e.g. `laravel-lang/lang`) | write `lang/id/` yourself (K3) |
| Fonts via CDN (Google Fonts, Bunny Fonts) and `@fontsource/*` packages | Poppins is loaded from local files (Section 4A) |
| Any package whose function can be achieved by built-in Laravel features in fewer than 30 lines | examples: formatting helpers, small traits, Storage wrappers |

### Status notes and usage rules per library

`simplesoftwareio/simple-qrcode` `[Verified 2026-11-17]`:

- Status: the last stable release is 4.2.0, dated 8 February 2021 (no new release since), 0 security advisories on Packagist, `ext-gd` is required, it depends on `bacon/bacon-qr-code` ^2.0, and PNG output needs `ext-imagick`.
- Before `composer require`, run `composer require simplesoftwareio/simple-qrcode --dry-run`. If it fails to resolve (e.g. a version conflict on `bacon/bacon-qr-code`): stop and follow the procedure below. Do not force it with `--ignore-platform-reqs` or by downgrading other packages to make it fit.
- Output is SVG ONLY (the package default). Do not use `->format('png')`, because it requires `ext-imagick`.
- Rendering it in Blade through `{!! !!}` is allowed only with a reason comment on the same line (K6).
- The QR content is only a unique code created by the server, never a name, a phone number, or other personal data.
- If the package cannot be installed: propose `bacon/bacon-qr-code` directly (the engine this package wraps) through the procedure. Do not swap packages silently.

`maatwebsite/excel`:

- Export of reports only. Do not use the import features.
- One export class per report in `app/Exports/`.
- Text cells that come from user input must be neutralized against formula injection (K17).

### Procedure for adding a library

Stop first and report these four things. Continue only after the developer approves in writing in the same session.

1. The problem: what cannot be done without this library.
2. Why built-in Laravel is not enough: name the built-in features that were considered and their shortcomings.
3. Package name + version + date of the last release + license, taken from the official Packagist/npm page (not from memory), with the source URL.
4. Impact on size and maintenance: for npm, the size difference of the files produced by `npm run build`; for Composer, the number of new transitive packages in `composer.lock`; for both, the result of `composer audit` or `npm audit`, the number of open issues, and whether the package is flagged as abandoned.

Hard ban: do not run `composer require` or `npm install <package-baru>` silently, including "just to try it". The only command allowed before approval is `composer require <package> --dry-run`, to collect the data for item 4.

After approval: install the reported version, make a separate commit `chore: add <package>` with the reason in the commit body, and note in the final report that the table in Section 2 needs to be updated by the developer.

---

## SECTION 3 — SECURITY

This checklist is checked in EVERY file that is created or changed, not only at the end of the task. Tick an item only after the file has been read. An item that is truly not relevant is written as `N/A` with the reason in the report.

- [ ] **K1. Authorization is always on the server, using middleware + Policy/Gate according to the logged-in role.**
  - Non-public routes must have `auth` middleware + a role middleware. Every action that reads or changes sensitive data calls a Policy/Gate: in a Controller use `Gate::authorize('update', $product)` or the `can:` middleware; in Livewire use `$this->authorize('update', $product)`.
  - Every public method of a Livewire component calls authorize BEFORE touching data. `[Verified 2026-11-17]` Action parameters and public properties can be modified by the client. Custom middleware is only re-applied on Livewire update requests if it is registered through `Livewire::addPersistentMiddleware()` and has no arguments: middleware with arguments such as `role:admin` is NOT preserved.
  - Hiding a button (`@can`, `@if`, `x-show`) is not protection.
  - Check: `php artisan route:list -v` shows no non-public route without `auth`; the first line of every public Livewire method contains authorize.

- [ ] **K2. Data ownership is enforced on the server; the owner's identity is taken from the login session.**
  - The owner or actor of the data is taken from `auth()->user()` or `auth()->id()`. Do not accept `user_id`, `member_id`, `cashier_id`, or a role marker from URL parameters, the query string, form input, or public Livewire properties.
  - Queries for user-owned data are restricted through a relation or scope from the logged-in user. A model loaded from an ID sent by the client must pass through a Policy (K1).
  - Livewire: a public property holding an ID that must not change gets `#[Locked]` (`use Livewire\Attributes\Locked;`) or is kept as a bound model. `[Verified 2026-11-17]` `#[Locked]` only blocks changes from the client, not from your own code.
  - Check: `grep -rnE "(user|member|cashier)_id" app/Livewire app/Http`, then read each hit: the value must not come from user input.

- [ ] **K3. All input is validated on the server.**
  - Controllers use a `FormRequest` in `app/Http/Requests/`. Livewire uses `rules()` + `messages()` (or a Form Object in `app/Livewire/Forms/`) and calls `$this->validate()` BEFORE calling an Action/Service.
  - Rules cover type, length, range, format, and uniqueness: `['required', 'string', 'max:100']`, `['required', 'integer', 'min:1', 'max:999']`, `Rule::unique('products', 'sku')->ignore($product)`.
  - Livewire action parameters (`wire:click="add($id)"`) are validated before use, e.g. `exists:products,id`.
  - Error messages are in Indonesian and specific per field and condition. Good: "Jumlah harus 1 sampai 999." Bad: "Input tidak valid." or "The quantity field is required."
  - Laravel does not ship with Indonesian. Write `lang/id/validation.php`, `lang/id/auth.php`, and `lang/id/pagination.php` manually (including `attributes`, e.g. `'name' => 'nama produk'`), then set `.env`: `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`, `APP_FAKER_LOCALE=id_ID`. Do not install a translation package.
  - Browser validation (`required`, `maxlength`, `type="number"`) is only a convenience and is never considered enough.
  - Check: a test sends wrong data (empty, too long, negative, not a number) and confirms that the error appears with an Indonesian message; `grep -rniE "The .* (field|must)" lang/id` returns nothing.

- [ ] **K4. Queries only through Eloquent / Query Builder with bindings.**
  - No raw SQL with string interpolation or concatenation: `DB::select("... $id")`, `whereRaw("price > $min")`, `DB::unprepared()`.
  - If `*Raw` is unavoidable, values must go through bindings: `whereRaw('price > ?', [$min])`.
  - Column names for `orderBy` that come from the user must go through an allowlist, because column names cannot be bound.
  - Check: `grep -rnE "DB::(select|statement|unprepared|raw)|whereRaw|selectRaw|orderByRaw|havingRaw|groupByRaw" app`, then read each hit: no variable is merged into the SQL string.

- [ ] **K5. `$fillable` in every model is narrow and explicit; `$guarded = []` is forbidden.**
  - `$fillable` contains only columns that users actually fill in. It must not contain `id`, role or permission markers, owner columns that come from the session, or stock or balance columns that are only changed by an Action/Service.
  - Do not use `$guarded = []`, `#[Unguarded]`, `Model::unguard()`, or `Model::unguarded()`.
  - Project style: the `protected $fillable` property. `[Verified 2026-11-17]` Laravel 13 provides an equivalent `#[Fillable([...])]` attribute, but it must not be mixed with `$fillable` in the same model (one source of truth).
  - Persist only from the validated array (`$validated`) into an Action/Service. Do not call `->save()` on a model that is bound directly to `wire:model`.
  - Check: `grep -rnE 'guarded|unguard|Unguarded' app` returns nothing; every model has a `$fillable` that does not contain the forbidden columns above.

- [ ] **K6. Blade output is always `{{ }}`; `{!! !!}` is forbidden except for SVG/QR from a trusted library.**
  - Every `{!! !!}` must carry a reason comment on the same line:

    ```blade
    {!! $qrSvg !!} {{-- aman: SVG dibuat simple-qrcode dari kode server, bukan input pengguna --}}
    ```

  - Do not use `x-html`, `innerHTML`, or `outerHTML` for user data; use `x-text` and `textContent`.
  - Check: `grep -rn "{!!" resources/views` — every hit has a reason comment on the same line; `grep -rnE "x-html|innerHTML|outerHTML" resources` returns nothing.

- [ ] **K7. Secrets only in `.env`; passwords are always hashed.**
  - No passwords, tokens, or API keys in code, chat, reports, logs, or commits. `.env.example` contains only keys without secret values.
  - `env()` is only called in `config/*.php`; other code uses `config()`.
  - Passwords are hashed with Laravel's built-in hashing (`Hash::make()` or the `hashed` cast). Do not use `md5`, `sha1`, `crypt`, or homemade hashes.
  - Initial accounts in seeders read the password from `.env` or generate a random one and show it once in the console. Do not use default passwords such as "password" or "12345678" in seeders that could run in production.
  - Check: `grep -rniE "password|secret|api_key" app routes database resources`, then read each hit: there is no literal secret value; `grep -rn "env(" app routes database resources` returns nothing.

- [ ] **K8. Related data changes are always in `DB::transaction`: all succeed or all fail.**
  - Examples of related changes: save the transaction + items + stock decrease + payment record. A failure in any step throws an exception inside the closure so that everything is rolled back.
  - Do not swallow exceptions inside a transaction (an empty `try/catch`). Effects outside the database (writing a file, sending something out) happen AFTER the transaction succeeds.
  - Check: a test that forces a failure in the last step, then confirms that no rows from the earlier steps remain.

- [ ] **K9. Decreasing stock/balance/quota requires `lockForUpdate()` and a re-check of the quantity inside the same transaction.**
  - Required pattern:

    ```php
    DB::transaction(function () use ($items) {
        // Urutkan id agar urutan penguncian konsisten dan deadlock berkurang.
        $products = Product::query()->whereKey($items->keys())->orderBy('id')->lockForUpdate()->get();

        foreach ($items as $id => $quantity) {
            $product = $products->firstWhere('id', $id);

            if ($product->stock < $quantity) {
                throw new DomainException("Stok {$product->name} tersisa {$product->stock}.");
            }

            $product->decrement('stock', $quantity);
        }
    }, 3); // percobaan ulang bila MySQL melaporkan deadlock
    ```

  - The re-check is done inside the transaction AFTER the lock is taken, not before the transaction.
  - Tables must be InnoDB (the MySQL default). Check: `SHOW CREATE TABLE products;` contains `ENGINE=InnoDB`.
  - SQLite does not support row locking, so a test on SQLite does not prove K9. Locking tests run on MySQL (Section 6).
  - Check: a test "stock 1, two purchases in sequence: the second is rejected and the stock stays 0, never negative".

- [ ] **K10. No data changes through GET; CSRF must not be disabled.**
  - Change, delete, process, and logout actions are always POST/PUT/PATCH/DELETE or Livewire actions. Do not use `<a href>` links that delete or process, and do not use a `Route::get(...)` that changes data.
  - Non-Livewire Blade forms must have `@csrf`. Do not exclude any route from CSRF protection and do not disable the CSRF middleware.
  - Check: `php artisan route:list --method=GET` shows no route named delete, destroy, process, pay, or logout; `grep -rniE "csrf" bootstrap/app.php app/Http/Middleware` shows no exceptions.

- [ ] **K11. File upload: validate mime and extension, images at most 2 MB, random name from the server, store through Storage, reject SVG and executable files.**
  - Image validation rules: `['required', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp']`. `[Verified 2026-11-17]` `mimes` checks the type from the file CONTENT, while `extensions` checks the extension in the file NAME; use both together.
  - The allowlist above already rejects SVG and executable files (`.php`, `.phtml`, `.phar`, `.html`, `.js`, `.exe`). Do not add `svg` to the list and do not use `allow_svg`. `[Verified 2026-11-17]` Laravel's `image` rule excludes SVG by default.
  - Random file name from the server: `$file->store('products', 'public')`. Do not use `getClientOriginalName()` or the client's extension for the stored name or path.
  - Livewire: `[Verified 2026-11-17]` temporary uploads are validated with the default rule `file|max:12288` (12 MB). Set `config/livewire.php` to `'temporary_file_upload' => ['rules' => 'file|mimes:jpg,jpeg,png,webp|max:2048']` so that files that are too large or of the wrong type are rejected before they are stored.
  - Check: a test uploads (a) `.svg`, (b) `.php`, (c) a `.jpg` whose content is text, (d) a 2.1 MB file: all are rejected. A valid upload is stored with a random name, and the client's original name does not appear in the path.

- [ ] **K12. Rate limiting on login and sensitive searches.**
  - Login: at most 5 attempts per minute per email + IP combination (`RateLimiter::tooManyAttempts()`, `hit()`, `clear()`). Message: "Terlalu banyak percobaan masuk. Coba lagi dalam {n} detik."
  - A sensitive search = a search that returns customers' personal data or looks up by a unique code (member code, QR content): at most 30 per minute per user.
  - `[Verified 2026-11-17]` `throttle` on a page route does NOT limit Livewire actions: all actions go through one update endpoint, and `throttle` is not a default persistent middleware. Limit INSIDE the action with `RateLimiter`.
  - The numbers 5 and 30 are project defaults; change them only with the developer's permission.
  - Check: a test calls login 6 times and the search 31 times within one minute; the following calls are rejected with an Indonesian message.

- [ ] **K13. Idempotency: a double click, resubmit, or reprocess must not duplicate data or deductions.**
  - Client: action buttons use `wire:loading.attr="disabled"` with `wire:target` pointing to their action.
  - Server (mandatory; the client is not enough): check the status INSIDE the transaction with the parent row locked (a transaction that already has a final status is rejected if processed again) and enforce a `unique` index on unique codes (transaction code, member code, etc.). Handle `Illuminate\Database\UniqueConstraintViolationException` with an Indonesian message. `[Verified 2026-11-17]` This class is available since Laravel 10.20 and appears in the Laravel API documentation for 10 through 13.
  - Do not create unique codes with "take the largest value and add 1" without a lock or a unique index.
  - Check: a test calling the pay action twice in a row on the same transaction produces one payment record and one stock deduction; a test saving the same unique code is rejected.

- [ ] **K14. Clean logs; errors shown to users do not leak stack traces, queries, or server paths.**
  - Do not write passwords, tokens, the contents of `.env`, or raw request contents to logs.
  - Production: `APP_ENV=production` and `APP_DEBUG=false`.
  - Provide Indonesian error pages in `resources/views/errors/` for 403, 404, 419, 429, 500, and 503, using the project's layout and UI components. Example for 419: "Sesi habis. Muat ulang halaman lalu coba lagi."
  - Check: `grep -rnE "Log::[a-z]+\(.*(password|token|request\(\)->all)" app` returns nothing; `.env.example` contains `APP_DEBUG=false`; all the error files above exist.

- [ ] **K15. Least privilege per role, and every access rule is also tested from the DENIED side.**
  - Each role only receives the actions it needs; new permissions are granted through an explicit Policy/Gate, not "everyone who is logged in may".
  - Every Policy method and every role middleware has a DENIED-side test: a guest is redirected to login; another role gets 403; another user's data gets 403 or 404. In Livewire use `->assertForbidden()`.
  - Check: the report contains a role × action table with the columns "allowed" and "denied (test name)".

- [ ] **K16. Prices, subtotals, and totals are recomputed on the server.**
  - Money values from the browser, forms, or public Livewire properties are not trusted. When processing a payment, fetch the unit price from the database and compute the subtotal and total in a Service/Action (`calculateTotal`).
  - Check: a test sends a fake price or total; the stored data still uses the server-computed numbers.

- [ ] **K17. Excel export neutralizes formula injection.**
  - Text cells from user input (product name, customer name, notes) that start with `=`, `+`, `-`, `@`, a tab, or CR can be interpreted by spreadsheets as formulas. `[Verified 2026-11-17]` Laravel Excel's default binder detects value types automatically.
  - Use `WithCustomValueBinder` on the export class: for non-numeric strings that match `/^[=+\-@\t\r]/`, write them as explicit text (`$cell->setValueExplicit($value, DataType::TYPE_STRING)`). Numbers stay numeric. Do not use `StringValueBinder` for a whole report, because it turns money columns into text.
  - Check: export data with the name `=1+1`, then open it in Excel or LibreOffice; the cell shows the text `=1+1`, not 2.

- [ ] **K18. Sessions and authentication.**
  - A successful login calls `$request->session()->regenerate()`. Logout through POST calls `Auth::logout()`, `session()->invalidate()`, and `session()->regenerateToken()`.
  - Production (HTTPS): `SESSION_SECURE_COOKIE=true` and `SESSION_HTTP_ONLY=true`.
  - The failed-login message does not distinguish between "email does not exist" and "wrong password": "Email atau kata sandi salah."
  - Check: a login test shows that the session ID changes; a logout test shows that a protected page redirects to login.

---

## SECTION 4 — UI/UX ANTI AI-SLOP, SENIOR FRONTEND & UI/UX DESIGNER STANDARD

This section locks the look of Wulita Handmade. The model's own taste and generic SaaS/template styles do not apply. A violation of 4A through 4E means the task is not finished. Every rule has a check; run it before declaring done.

### 4A. WULITA COLOR SYSTEM & DESIGN STYLE — LOCKED, MUST NOT BE REPLACED WITH A GENERIC STYLE

All color and style rules follow the existing Wulita Handmade identity from the previous Wulita system, not the model's taste and not a SaaS/template style. Its character is warm, earthy, natural, and artisanal, like Gorontalo handmade crafts: wood brown, burnt amber, and ivory. NOT cold, NOT tech-blue, NOT pastel, NOT neon.

#### Tokens: define ONCE in `resources/css/tokens.css`

The token names below are written exactly. Do not use new random hex values per page. Do not introduce colors outside this palette without the developer's permission.

```css
/* resources/css/tokens.css — satu-satunya tempat nilai warna, font, radius, ukuran teks, dan bayangan didefinisikan. */

/* Poppins dimuat dari berkas lokal agar kasir tetap tampil benar saat internet toko putus. */
@font-face {
    font-family: 'Poppins';
    font-style: normal;
    font-weight: 400;
    font-display: swap;
    src: url('../fonts/poppins-latin-400.woff2') format('woff2');
}
/* Ulangi blok @font-face yang sama untuk bobot 500, 600, dan 700. */

:root {
    color-scheme: light; /* tanpa mode gelap: cegah browser menggelapkan kontrol form sendiri */

    --wulita-primary: #B45309;
    --wulita-primary-hover: #92400E;
    --wulita-primary-active: #78350F;
    --wulita-primary-soft: #FEF3C7;
    --wulita-primary-softer: #FFFBEB;
    --wulita-bg: #FCF9F1;
    --wulita-surface: #FFFFFF;
    --wulita-surface-warm: #F5EFE3;
    --wulita-dark: #2D241E;
    --wulita-text-secondary: #6F6154;
    --wulita-border: #E7DDD0;
    --wulita-border-strong: #D6C7B2;

    /* Status dan lencana: varian hangat yang diredam, hanya memberi nama pada warna yang sudah ditetapkan. */
    --wulita-success: #3E7C4F;
    --wulita-success-soft: #EAF4EC;
    --wulita-warning: #D97706;
    --wulita-danger: #9E2B25;
    --wulita-danger-soft: #F9ECEB;
    --wulita-silver-soft: #EFEAE3;
}

/* Kosongkan skala bawaan Tailwind: kelas di luar sistem ini tidak menghasilkan CSS apa pun. */
@theme {
    --color-*: initial;
    --font-*: initial;
    --font-sans: 'Poppins', ui-sans-serif, system-ui, sans-serif;
    --font-weight-*: initial;
    --font-weight-normal: 400;
    --font-weight-medium: 500;
    --font-weight-semibold: 600;
    --font-weight-bold: 700;
    --text-*: initial;
    --text-xs: 0.75rem;
    --text-xs--line-height: 1.25rem;
    --text-sm: 0.875rem;
    --text-sm--line-height: 1.5rem;
    --text-base: 1rem;
    --text-base--line-height: 1.5rem;
    --text-xl: 1.25rem;
    --text-xl--line-height: 1.75rem;
    --text-2xl: 1.5rem;
    --text-2xl--line-height: 2rem;
    --radius-*: initial;
    --radius-lg: 0.5rem;  /* 8px: tombol, input, badge */
    --radius-xl: 0.75rem; /* 12px: kartu */
    --shadow-*: initial;
    --drop-shadow-*: initial;
    --shadow-wulita: 0 4px 16px rgba(45, 36, 30, 0.08); /* satu-satunya bayangan: modal dan dropdown */
}

/* Utilitas warna dipetakan ke token di :root; nama token tidak berubah. */
@theme inline {
    --color-wulita-primary: var(--wulita-primary);
    --color-wulita-primary-hover: var(--wulita-primary-hover);
    --color-wulita-primary-active: var(--wulita-primary-active);
    --color-wulita-primary-soft: var(--wulita-primary-soft);
    --color-wulita-primary-softer: var(--wulita-primary-softer);
    --color-wulita-bg: var(--wulita-bg);
    --color-wulita-surface: var(--wulita-surface);
    --color-wulita-surface-warm: var(--wulita-surface-warm);
    --color-wulita-dark: var(--wulita-dark);
    --color-wulita-text-secondary: var(--wulita-text-secondary);
    --color-wulita-border: var(--wulita-border);
    --color-wulita-border-strong: var(--wulita-border-strong);
    --color-wulita-success: var(--wulita-success);
    --color-wulita-success-soft: var(--wulita-success-soft);
    --color-wulita-warning: var(--wulita-warning);
    --color-wulita-danger: var(--wulita-danger);
    --color-wulita-danger-soft: var(--wulita-danger-soft);
    --color-wulita-silver-soft: var(--wulita-silver-soft);
}
```

CSS structure rules:

- `[Verified 2026-11-17]` Tailwind 4 uses `@theme inline` when theme variables refer to other variables, and `--color-*: initial` removes the whole default palette. Every token is available as the utilities `bg-wulita-*`, `text-wulita-*`, `border-wulita-*`, and `ring-wulita-*`.
- `resources/css/app.css` contains only `@import 'tailwindcss';`, the three project imports (`@import './tokens.css';`, `@import './components.css';`, `@import './print.css';`), and the `@source` lines from the skeleton. Do not write tokens or any other CSS rules in `app.css`. Delete the skeleton's `@theme` block (the Instrument Sans font), because fonts are managed by `tokens.css`.
- `components.css` contains only base rules used by the whole application:

```css
/* resources/css/components.css — aturan dasar global; gaya komponen ada di Blade x-ui.*. */
@layer base {
    body {
        background-color: var(--wulita-bg);
        color: var(--wulita-dark);
    }

    /* Tailwind 4 memakai currentColor untuk border bawaan; kembalikan ke garis hangat Wulita. */
    *, ::after, ::before, ::backdrop, ::file-selector-button {
        border-color: var(--wulita-border);
    }

    /* Garis solid wajib ada agar kontras fokus ≥ 3:1; halo transparan hanya pelengkap. */
    :focus-visible {
        outline: 2px solid var(--wulita-primary);
        outline-offset: 2px;
        box-shadow: 0 0 0 4px color-mix(in srgb, var(--wulita-primary) 20%, transparent);
    }
}

@media (prefers-reduced-motion: reduce) {
    *, ::after, ::before {
        animation-duration: 0.01ms !important;
        transition-duration: 0.01ms !important;
    }
}
```

- Check: `npm run build` passes; `grep -rn "Instrument" resources` and `grep -rn "bunny.net" resources` return nothing.

#### Token mapping

| Token | Value | Historical equivalent | Function |
|---|---|---|---|
| `--wulita-primary` | `#B45309` | amber-700 | main color: primary button, active link, accent, focus |
| `--wulita-primary-hover` | `#92400E` | amber-800 | hover of the primary button |
| `--wulita-primary-active` | `#78350F` | amber-900 | pressed state; text on a very light amber background |
| `--wulita-primary-soft` | `#FEF3C7` | amber-100 | background of badges, highlights, selected rows |
| `--wulita-primary-softer` | `#FFFBEB` | amber-50 | background of very light accent panels |
| `--wulita-bg` | `#FCF9F1` | ivory | background of the whole application |
| `--wulita-surface` | `#FFFFFF` | — | surface of cards and tables |
| `--wulita-surface-warm` | `#F5EFE3` | — | secondary warm surface: sidebar, table header, cashier summary panel |
| `--wulita-dark` | `#2D241E` | charcoal brown | main text and headings |
| `--wulita-text-secondary` | `#6F6154` | — | secondary text and captions (warm brown family, not blue-gray); also the info status color |
| `--wulita-border` | `#E7DDD0` | — | standard border line |
| `--wulita-border-strong` | `#D6C7B2` | — | emphasis line, section separator |
| `--wulita-success` | `#3E7C4F` | — | success status |
| `--wulita-success-soft` | `#EAF4EC` | — | success status background |
| `--wulita-warning` | `#D97706` | amber-600 | warning status; 3rd chart color |
| `--wulita-danger` | `#9E2B25` | muted brick red | danger status |
| `--wulita-danger-soft` | `#F9ECEB` | — | danger status background |
| `--wulita-silver-soft` | `#EFEAE3` | — | Silver badge background |

Name correction `[Verified 2026-11-17]`: the labels "amber-xxx" above refer to the Tailwind v3 palette. Tailwind 4's default palette uses OKLCH and its values differ: amber-700 in v4 ≈ `#BB4D00` (not `#B45309`) and amber-600 in v4 ≈ `#E17100` (not `#D97706`). The hex values in `tokens.css` are the only source of truth. Do not use the class `bg-amber-700` or similar ones, because the `--color-*: initial` reset makes them generate no CSS, so they would render without color.

#### Status colors (always accompanied by text or an icon, never by color alone)

| Status | Background | Text | Line / icon | Contrast note |
|---|---|---|---|---|
| Success | `--wulita-success-soft` | `--wulita-dark` | `--wulita-success` | `--wulita-success` text on this background is only 4.44:1, so it is forbidden for text |
| Warning | `--wulita-primary-soft` | `--wulita-primary-active` | `--wulita-warning` | `--wulita-warning` is only 2.86:1 on this background, so it is forbidden for text |
| Danger | `--wulita-danger-soft` | `--wulita-danger` | `--wulita-danger` | 6.45:1 |
| Info | `--wulita-surface-warm` | `--wulita-text-secondary` | `--wulita-text-secondary` | NOT blue; 5.22:1 |

#### Member level badge colors (flat and dignified)

| Level | Background | Text | Line / icon |
|---|---|---|---|
| Bronze | `--wulita-primary-soft` | `--wulita-primary` (4.51:1, just above the limit: do not lower the opacity or change the background) | `--wulita-primary` |
| Silver | `--wulita-silver-soft` | `--wulita-text-secondary` (4.99:1) | `--wulita-text-secondary` |
| Gold | `--wulita-primary-soft` | `--wulita-primary-active` (8.15:1) | `--wulita-warning` |

No glossy gold, metallic, or gradient effect on any badge.

#### Charts, shadows, focus, fonts, assets

- **Charts/dashboard:** only the Wulita amber-brown family, in this order: series 1 `--wulita-primary`, series 2 `--wulita-primary-hover`, series 3 `--wulita-warning` (#D97706), series 4 `--wulita-border-strong` (#D6C7B2). A single-series chart uses series 1. Grid lines use `--wulita-border`, axis labels use `--wulita-text-secondary`. No colorful default palette from a library. Series 4 is only 1.66:1 against white, so it is only for supporting series that have direct value labels; series must also be distinguished through a legend or labels, not by color alone. In JavaScript the colors are read from the tokens, not rewritten:

```js
const css = getComputedStyle(document.documentElement);
const token = (name) => css.getPropertyValue(name).trim();
const seriesColors = [
    '--wulita-primary',
    '--wulita-primary-hover',
    '--wulita-warning',
    '--wulita-border-strong',
].map(token);
```

- **Shadows:** only `shadow-wulita` (color `rgba(45, 36, 30, 0.08)`, a transparent dark brown), a single level, only for modals and dropdowns. No pure black or colored shadows. Ordinary cards use just a border.
- **Keyboard focus ring:** `--wulita-primary` with light opacity as a halo (already in `components.css`) AND a solid 2 px line. Do not use `outline-none`, `outline-0`, or `focus:outline-none` without a replacement; a ring that is only a transparent halo without a solid line is forbidden because the focus contrast would be below 3:1.
- **Font:** Poppins only, weights 400/500/600/700 (`font-normal`, `font-medium`, `font-semibold`, `font-bold`). Headings use `--wulita-dark`. Small labels may be uppercase with letter-spacing as needed (`text-xs font-medium uppercase tracking-wide`); everything else is normal sentence case. The `woff2` latin-subset files for the four weights are stored in `resources/fonts/` together with the license file `OFL.txt` (Poppins is licensed under the SIL OFL). No `<link>` tags to font CDNs and no `@fontsource/*` packages without the Section 2 procedure.
- **Logo and photos:** use the official Wulita Handmade logo and real product photos when available. If the logo is not in the repo, ask the developer. Do not create a logo, a brand icon, or a replacement palette.
- **Texture and motifs:** generally plain and clean. The only ornaments allowed: a thin line accent (`border-b border-wulita-border`) or a very faint woven pattern in the `--wulita-border` color on the header/footer, low contrast and not disturbing reading. The woven pattern is used only if the developer supplies the file; do not create your own pattern. No other ornaments.
- **Printed receipt:** exempt from the screen palette: black on white, logo on top, no colored background, no shadow. Its rules live only in `print.css`, the only file outside `tokens.css` that may contain color values (`#000000` and `#FFFFFF`):

```css
/* resources/css/print.css — struk hitam di atas putih; semua selain area struk disembunyikan. */
@media print {
    body * { visibility: hidden; }
    [data-print-area], [data-print-area] * { visibility: visible; }
    [data-print-area] { position: absolute; inset: 0 auto auto 0; width: 100%; }
    body { background: #FFFFFF; color: #000000; }
}
```

#### Explicit prohibitions on color and style

- Do not change the primary color to blue, green, purple, or another brand color.
- No cold gray (slate or bluish gray) for text, backgrounds, or lines.
- No raw Tailwind colors per component (e.g. `bg-blue-600`, `text-gray-500`, `text-white`) outside the token mapping above.
- No hex, `rgb()`, `hsl()`, or `oklch()` in Blade, JavaScript, and CSS outside `tokens.css` and `print.css`, and no `style="color: ..."` attributes.
- Check (all must return nothing):

```
grep -rnE '(bg|text|border|ring|fill|stroke|from|via|to|divide|outline|shadow|accent|caret|decoration)-(slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|white|black)(-[0-9]{2,3})?\b' resources app
grep -rnE '#[0-9A-Fa-f]{6}\b|#[0-9A-Fa-f]{3}\b|rgba?\(|hsla?\(|oklch\(' resources app --include=*.php --include=*.js --include=*.css | grep -vE 'resources/css/(tokens|print)\.css'
```

#### Contrast verification results `[Verified 2026-11-17]`

Computed with the WCAG 2.x relative luminance formula. The AA limit for normal text is 4.5:1. Only pairs with the status PASS may be used for text.

| Text / icon | On | Ratio | Status |
|---|---|---|---|
| `--wulita-dark` | `--wulita-bg` / `--wulita-surface` / `--wulita-surface-warm` | 14.44 / 15.19 / 13.26 | PASS |
| `--wulita-dark` | `--wulita-primary-soft` / `--wulita-success-soft` / `--wulita-danger-soft` | 13.64 / 13.49 / 13.18 | PASS |
| `--wulita-text-secondary` | `--wulita-bg` / `--wulita-surface` / `--wulita-surface-warm` / `--wulita-silver-soft` | 5.68 / 5.98 / 5.22 / 4.99 | PASS |
| `--wulita-primary` | `--wulita-bg` / `--wulita-surface` / `--wulita-primary-soft` | 4.77 / 5.02 / 4.51 | PASS |
| `--wulita-primary` | `--wulita-surface-warm` (sidebar, table header, cashier panel) | 4.39 | FAIL: use `--wulita-primary-hover` (6.19) |
| `--wulita-primary-hover` | `--wulita-bg` / `--wulita-surface-warm` | 6.74 / 6.19 | PASS |
| `--wulita-primary-active` | `--wulita-primary-soft` / `--wulita-surface-warm` | 8.15 / 7.92 | PASS |
| `--wulita-surface` (white) | background `--wulita-primary` / `--wulita-primary-hover` / `--wulita-danger` | 5.02 / 7.09 / 7.43 | PASS |
| `--wulita-danger` | `--wulita-surface` / `--wulita-danger-soft` | 7.43 / 6.45 | PASS |
| `--wulita-success` | `--wulita-surface` | 5.00 | PASS |
| `--wulita-success` | `--wulita-success-soft` | 4.44 | FAIL: text uses `--wulita-dark` |
| `--wulita-warning` | `--wulita-surface` / `--wulita-bg` | 3.19 / 3.03 | FAIL for text; only for a line or an icon next to text |
| `--wulita-warning` | `--wulita-primary-soft` / `--wulita-surface-warm` | 2.86 / 2.78 | FAIL for text and below 3:1 for icons: accompanying text is mandatory |
| `--wulita-border` / `--wulita-border-strong` | `--wulita-surface` | 1.34 / 1.66 | decorative only; a form control must not be recognizable only by its border (the label must be visible, 4C) |

Derived rules:

- Hover and active of the primary button use the tokens `--wulita-primary-hover` and `--wulita-primary-active`. Do not use an opacity modifier on the button background (`bg-wulita-primary/90`): white text drops to 4.21:1.
- Hover and active of the danger button may be `bg-wulita-danger/90` (6.07:1) and `bg-wulita-danger/80` (4.90:1); not more transparent.
- Repeat the measurement if the palette changes or when in doubt:

```php
<?php
// Usage: php contrast.php '#B45309' '#FFFFFF'
function luminance(string $hex): float
{
    [$r, $g, $b] = array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
    $linear = fn ($c) => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

    return 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
}

[$a, $b] = [luminance($argv[1]), luminance($argv[2])];
printf("%.2f:1\n", (max($a, $b) + 0.05) / (min($a, $b) + 0.05));
```

### 4B. LIST OF AI-SLOP PROHIBITIONS

Every item below is a violation that makes the work count as NOT FINISHED. Run the check commands; the result must be empty, or each hit must be justified one by one in the report.

- **A1. Gradients** in purple, blue, pink, or any gradient as the main background. Check: `grep -rniE "gradient|bg-(linear|radial|conic)|\b(from|via|to)-wulita" resources` returns nothing.
- **A2. Glassmorphism** (frosted glass, blur, stacked transparency). Check: `grep -rnE "backdrop-|filter: *blur|[ \"]blur-(sm|md|lg|xl|2xl|3xl)" resources` returns nothing (the `.blur` modifier on `wire:model` is not a violation).
- **A3. Blobs, waves, and abstract ornaments.** SVG is only allowed in `resources/views/components/ui/icons/` and for the official logo. Check: `grep -rn "<svg" resources/views --include=*.blade.php | grep -v "components/ui/icons"` returns nothing.
- **A4. Generic stock illustrations** (people, mascots, startup-style illustrations) and stock photos. The only images allowed are the official logo and real product photos. Check: `find resources public -type f \( -name "*.png" -o -name "*.jpg" -o -name "*.jpeg" -o -name "*.webp" -o -name "*.gif" \) -not -path "public/build/*" -not -path "public/storage/*"` lists only the official logo.
- **A5. Glossy 3D icons** and raster or full-color icons. Icons are outline SVG of one family only (S10).
- **A6. Emoji** as icons, bullets, or decoration, including in flash messages and button text. Check: `LC_ALL=C.UTF-8 grep -rnP "[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B50}]" app resources lang` returns nothing.
- **A7. Icons that mix styles and stroke widths.** Check: `grep -L 'stroke-width="1.5"' resources/views/components/ui/icons/*.blade.php` prints nothing; `grep -rnE "fa-|bi-|<i class" resources` returns nothing.
- **A8. `rounded-3xl` or `rounded-full` on all elements.** Radius is only 8px (`rounded-lg`) and 12px (`rounded-xl`). Check: `grep -rnE "rounded-(sm|md|2xl|3xl|4xl)" resources` returns nothing; `grep -rn "rounded-full" resources` hits only on elements that are truly round (status dots, spinners), not on buttons, inputs, cards, badges, or product photos.
- **A9. Large colored shadows on all cards.** Only `shadow-wulita`, only for modals and dropdowns. Check: `grep -rnE "shadow-|drop-shadow" resources | grep -v "shadow-wulita"` returns nothing; `grep -rn "shadow-wulita" resources` appears only in `confirm-modal` and dropdowns.
- **A10. A card inside a card.** Sub-sections inside one Card are separated with `border-t border-wulita-border`, not with a new Card. Check: read the structure of every view; there is no `<x-ui.card>` inside the slot of an `<x-ui.card>`.
- **A11. A landing-page-style hero on working application pages** (big banner, tagline, illustration, big call-to-action button). The first element of the content of a working page is `x-ui.page-header`. Check: open every new working page.
- **A12. Giant headings on working pages.** At most `text-2xl`. Check: `grep -rnE "text-(3xl|4xl|5xl|6xl|7xl|8xl|9xl)" resources` returns nothing.
- **A13. Generic marketing text** such as "Selamat datang di dashboard modern Anda". A page title is the name of the work object ("Produk", "Kasir", "Laporan Penjualan"), not a greeting or a slogan. Check: `grep -rniE "selamat datang|dashboard modern|solusi|revolusi|canggih|seamless|powerful" resources lang`, and each hit is justified.
- **A14. Lorem ipsum.** Check: `grep -rniE "lorem|ipsum|dolor sit" resources app database` returns nothing.
- **A15. Sample data written directly in the view.** Data always comes from the database; test data only through a Seeder/Factory. Check: `grep -rnE "Rp ?[0-9]" resources/views` returns nothing; change the database contents and make sure the view changes with it.
- **A16. Excessive badges/pills.** A Badge is only for status (Enum values) and member level; at most one Badge per table row or small card, except for separate status and level columns. No decorative or marketing badges. Check: read every `x-ui.badge`; its value comes from an Enum.
- **A17. Bouncing, floating, or parallax animation, or a transition over 250 ms.** Check (all must return nothing): `grep -rnE "animate-(bounce|ping|pulse)|hover:-?translate|hover:scale|group-hover:-?translate|parallax|@keyframes" resources` and `grep -rnP "duration-(?!150\b|200\b)\d+" resources`. `animate-spin` only on the loading indicator. Chart.js uses an `animation.duration` of at most 200.
- **A18. A half-finished dark mode.** The application is light only. Check: `grep -rnE "dark:|prefers-color-scheme|color-scheme: *dark|class=\"dark" resources` returns nothing; `color-scheme: light` is in `:root`.
- **A19. Styles that change from page to page within one area.** All pages of one area use the same area layout, the same PageHeader, and the same `x-ui.*` components. No `<style>` blocks and no `style=` attributes in Blade (except a dynamic width from data, with a reason comment). Check: `grep -rnE "<style|style=\"" resources/views` returns nothing or is justified.

### 4C. MANDATORY SENIOR RULES

**S1. Hierarchy readable within 3 seconds: page title, then the main action, then the content.** Required order: `x-ui.page-header` (title + at most one primary action), a filter or search row if any, then the content. Check: every working page has exactly one `x-ui.page-header` as the first element of its content.

**S2. Spacing is only multiples of 4px/8px, with no magic numbers.** Use whole steps of the Tailwind scale (`p-1` = 4px, `p-2` = 8px, `p-3` = 12px, `p-4` = 16px, etc.). Do not use decimal steps or arbitrary values. Check (all must return nothing):

```
grep -rnE '\b(p|px|py|pt|pr|pb|pl|m|mx|my|mt|mr|mb|ml|gap|gap-x|gap-y|space-x|space-y)-[0-9]+\.[0-9]+' resources
grep -rnE '\[[0-9.]+(px|rem|em)\]' resources
```

**S3. A limited type scale with generous line-height.** Other sizes generate no CSS, because the scale is emptied in `tokens.css`.

| Element | Classes |
|---|---|
| Page title (20–24px, semibold) | `text-xl font-semibold text-wulita-dark` (`md:text-2xl` is allowed) |
| Section title (16px, semibold) | `text-base font-semibold text-wulita-dark` |
| Body (14px) | `text-sm text-wulita-dark` |
| Caption (12px) | `text-xs text-wulita-text-secondary` |
| Total in the cashier panel | `text-2xl font-semibold text-wulita-dark` (the largest size that exists) |

Captions use 12px because 13px has no standard utility and is not a multiple of 4px. The default line-heights of the scale are 14px/24px, 16px/24px, and 12px/20px.

**S4. Money amounts are always right-aligned in the format `Rp150.500`.** No space after "Rp", a dot as the thousands separator, no decimals; the header of a money column is also right-aligned (`text-right`).

- PHP: the component `<x-ui.money :amount="$total" />`, which uses `'Rp'.number_format($amount, 0, ',', '.')`, is the only place that formats Rupiah in PHP.
- JavaScript: the module `resources/js/modules/format-rupiah.js` contains `'Rp' + new Intl.NumberFormat('id-ID').format(amount)`, the only place in JavaScript.
- Excel: money cells contain numbers with a column format, not the text "Rp...".
- Check: `grep -rn "number_format" app resources` appears only in `components/ui/money.blade.php`; a test confirms that `150500` is displayed as `Rp150.500`.

**S5. Consistent radius; cards need only a border.** Buttons, inputs, and badges use 8px (`rounded-lg`); cards use 12px (`rounded-xl`). An ordinary card is `border border-wulita-border bg-wulita-surface` without a shadow. A single-level soft shadow (`shadow-wulita`) is only for modals and dropdowns.

**S6. One primary action per screen; secondary actions are ghost/outline; dangerous actions are separated, colored as danger, with a confirmation that names the object.**

- Only one `<x-ui.button variant="primary">` is visible at a time per screen (an open modal has its own single primary action).
- Dangerous actions (delete, cancel a transaction) use the `danger` variant, are placed apart from the primary action (not adjacent to it), and always go through `x-ui.confirm-modal`. The confirmation text names the object: `Hapus produk "Tas Anyaman Bunga"? Tindakan ini tidak dapat dibatalkan.` The confirm button is labeled with a verb + object ("Hapus produk"), not "Ya".
- Check: the number of simultaneously visible `variant="primary"` buttons per page = 1; there is no `wire:click="delete..."` that deletes directly without a modal.

**S7. All states are designed and visible: loading, empty, error, success.**

- Loading: the button is disabled (`wire:loading.attr="disabled"` + `wire:target`) with a spinner SVG indicator (`animate-spin`) and the text "Memproses…"; lists or tables show the text "Memuat data…". No blinking skeletons.
- Empty: `x-ui.empty-state` contains a sentence specific to the context + one sensible action. Example: "Belum ada produk. Tambahkan produk pertama untuk mulai berjualan." with a button "Tambah produk". Do not use "Tidak ada data."
- Error: a specific message right under the related field through `x-ui.input` (K3). A non-field error uses `x-ui.alert` with the danger variant above the form, with `role="alert"`.
- Success: `x-ui.alert` with the success variant that states the concrete result, e.g. `Produk "Tas Anyaman Bunga" berhasil disimpan.` or `Pembayaran Rp150.500 berhasil dicatat.` Do not use just "Berhasil!".
- Check: for every new screen or form, the report states in the manual test steps how to trigger all four states.

**S8. Click targets are at least 44px on screens that are used quickly and repeatedly, especially the cashier screen.** Use `h-11` or `min-h-11` (44px). The `lg` button size = 44px; `md` (40px, `h-10`) only on management screens. `[Verified 2026-11-17]` WCAG 2.2 SC 2.5.8 requires at least 24px; 44px is a stricter project standard. Check: measure through DevTools the product button, the Pay button, and the delete-item button on the cashier screen: all are ≥ 44×44px.

**S9. Accessibility.**

- Keyboard focus is visible with the primary-color ring (4A).
- Form labels are always visible above the field; a placeholder is not a label. `<label for>` is linked to the field's `id`.
- Text contrast meets WCAG AA (SC 1.4.3, 4.5:1) according to the 4A table. A form control must not be recognizable only by its border, because `--wulita-border-strong` is only 1.66:1.
- Icon-only buttons must have an Indonesian `aria-label`. Error messages are linked through `aria-describedby`. Table column headers use `<th scope="col">`.
- Check: `<html lang="id">` is in every layout; the whole main flow can be completed with only the keyboard (Tab, Enter, Esc).

**S10. Icons are only inline SVG of one family, consistent on all pages.**

- Choose ONE family: Heroicons outline or Lucide; do not mix them. Stroke 1.5, size 18–20px: `size-5` (20px) is the standard, `size-4.5` (18px) is for dense tables.
- One Blade file per icon in `resources/views/components/ui/icons/`, used as `<x-ui.icons.plus class="size-5" />`, containing `fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"`. Heroicons outline already has stroke 1.5; Lucide icons must be set to 1.5.
- Include the license file of the chosen family (Heroicons: MIT; Lucide: ISC) in the same folder.
- Check: A7.

**S11. Product photos use real photos.** A product without a photo is shown as an ivory box (`bg-wulita-bg border border-wulita-border rounded-lg`) containing a simple SVG icon (an image icon) in `text-wulita-text-secondary`. No generic placeholders: stock images, randomly colored initials, or the text "No Image".

**S12. Transitions are only 150–200 ms ease for hover, focus, and modals.** Use `transition` (150 ms default) or `transition duration-200`. No other decorative animation. Check: A17.

**S13. The UI language is natural Indonesian that is specific to the shop context, not a template translation.**

- Standard button labels: "Simpan", "Batal", "Hapus produk", "Ubah", "Tambah produk", "Cari", "Bayar", "Cetak struk", "Ekspor ke Excel", "Kembali", "Masuk", "Keluar". Forbidden: "Submit", "Cancel", "OK", "Yes/No", "Proceed".
- Error messages: what went wrong + how to fix it, with no apology. Example: `Jumlah melebihi stok. Stok "Tas Anyaman Bunga" tersisa 2.`
- Dates are displayed as `17 November 2026` through `translatedFormat('d F Y')`.
- One term for one thing throughout the application (e.g. always "Produk", "Stok", "Struk", "Member"). Do not switch terms between pages.
- Check: read all new display strings; there are no English words except standard technical terms (e.g. "QR", "Excel").

### 4D. CHARACTER PER SCREEN TYPE + REUSABLE COMPONENTS

#### Management/dashboard screens: calm and informative

- Order: PageHeader, filter if any, number cards, then a table or chart. Uses the `management` layout.
- Number cards with clear labels: the label `text-sm text-wulita-text-secondary` on top, the number `text-2xl font-semibold text-wulita-dark`.
- A tidy table: header `bg-wulita-surface-warm`, money columns right-aligned, selected row `bg-wulita-primary-soft`, and `x-ui.pagination` at the bottom.
- A simple one-color chart (`--wulita-primary`). The chart title states what is measured and its period.

#### Cashier screen: utilitarian and fast

- At 1280px (`xl:`) a two-column layout: on the left the `ProductGrid`, scrolled inside its own container; on the right a summary panel of fixed width (`w-96`) on `bg-wulita-surface-warm`. The screen height is `h-dvh`; the page is not scrolled. Only the `ProductGrid` and the cart item list scroll inside their containers.
- The summary panel, the total, and the "Bayar" button are ALWAYS visible without scrolling; the total and the button stick to the bottom of the panel. The "Bayar" button uses the `lg` size and is as wide as the panel.
- Product choices are large and easy to click: the whole product card is a click target ≥ 44px (S8). Initial focus is in the product search field.
- No distracting decoration: no animation, no background photos, no large saturated colors. Comfortable on a 1280px laptop for hours of use. Uses the `cashier` layout.
- Check: in DevTools at 1280×720 with 10 items in the cart, the summary, the total, and the Pay button are fully visible without page scroll.

#### Member/customer screen: mobile-first and easy to read

- Base styles are written for a 360px width; breakpoints only add (`md:`), never remove. One column: `mx-auto w-full max-w-md px-4`. Uses the `member` layout.
- The main information (e.g. the member level) is large: `text-2xl font-semibold`, with the caption below it in `text-sm`.
- Status and progress are written in human sentences, not only a percentage bar or raw numbers. Style example (not a business rule): "Level Anda saat ini Silver."
- Check: in DevTools at 360×640 there is no horizontal scroll, click targets are ≥ 44px, and body text is ≥ 14px.

#### Reusable components: created ONCE in `resources/views/components/ui/`

| Component | Usage | Must support |
|---|---|---|
| Button | `<x-ui.button>` | variants `primary`, `secondary` (outline), `ghost`, `danger`; sizes `md` (40px) and `lg` (44px); a `loading` state (disabled + spinner + the text "Memproses…"); `type` defaults to `button`; the primary hover/active use the `-hover` and `-active` tokens |
| Input+Label+Error | `<x-ui.input>` | the label is ALWAYS visible above the field; `id` and `for` are linked; the error message from `$errors` right under the field with `aria-invalid` and `aria-describedby`; optional help text; forwards `wire:model` |
| Card | `<x-ui.card>` | `border border-wulita-border rounded-xl bg-wulita-surface`; no shadow; must not be inside another Card |
| Table | `<x-ui.table>` | an `overflow-x-auto` wrapper; header `bg-wulita-surface-warm`; `th scope="col"`; money columns `text-right` |
| Badge | `<x-ui.badge>` | status variants (success, warning, danger, info) and level variants (bronze, silver, gold) exactly per the 4A tables; takes its value from an Enum |
| ModalKonfirmasi | `<x-ui.confirm-modal>` | a native `<dialog>` element with `showModal()` (focus is trapped and Esc closes it without a library); names the object; a cancel button (ghost) + a confirm button with verb + object; `shadow-wulita`; backdrop `backdrop:bg-wulita-dark/40` |
| EmptyState | `<x-ui.empty-state>` | an SVG icon + a specific sentence + one action (slot) |
| PageHeader | `<x-ui.page-header>` | the title (S3) + an action slot with at most one primary action |
| Pagination | `<x-ui.pagination>` | one pagination view for all lists, installed through `{{ $items->links('components.ui.pagination') }}` or `paginationView()` in a Livewire component; in Livewire lists the links use Livewire pagination actions, not an `href` to a page URL; the texts "Sebelumnya", "Berikutnya", "Menampilkan 1–20 dari 134 data" |
| Alert (supporting) | `<x-ui.alert>` | success, warning, danger, and info variants per the 4A status table; icon + text; `role="status"` (success, info) or `role="alert"` (warning, danger) |
| Money (supporting) | `<x-ui.money>` | the only Rupiah format in PHP (S4) |

Component rules:

- One layout per area in `resources/views/layouts/` (`management`, `cashier`, `member`). All of them load `@vite(['resources/css/app.css', 'resources/js/app.js'])`, `<html lang="id">`, and the viewport meta tag.
- Do not copy the same long Tailwind class block into many files, and do not style the same component differently per page. Check (both must return nothing):

```
grep -rhoE 'class="[^"]{80,}"' resources/views | sort | uniq -d
grep -rnE '<(button|input|table|dialog)\b' resources/views --include=*.blade.php | grep -v 'resources/views/components/ui/'
```

- Exception for the second check: `<input type="hidden">`. A new component beyond the eleven above is created only when the same pattern appears for the third time (the rule of Section 6).

### 4E. Responsive — 3 Devices: Phone, Tablet, Laptop

This sub-section adds responsive behavior on top of 4A through 4D. It never replaces them: the palette, the tokens, the components, and every prohibition above stay in force at every width. Its rules are numbered R1–R7 so that reports can cite them.

**R1. Mobile-first with Tailwind breakpoints.**

- Write the base styles for the phone, then enhance upward with Tailwind breakpoints: base = phone (< 768px), `md` = portrait tablet (≥ 768px), `lg` = landscape tablet / small laptop (≥ 1024px), `xl` = laptop (≥ 1280px). `[Verified 2026-11-17]` Tailwind 4 defaults: `md` = 48rem, `lg` = 64rem, `xl` = 80rem, `2xl` = 96rem (1536px).
- Do not define custom numeric breakpoints. Do not write the desktop layout first and then shrink it as an afterthought. `sm:` is not used (the base styles already cover phones). `2xl:` is used only to add the fifth product column of the cashier grid (R6).
- Check (must return nothing): `grep -rnE '(^|[ "])sm:|(min|max)-\[[0-9]|@media *\((min|max)-width' resources`

**R2. Mandatory test widths.**

- Phone 390 × 844; tablet 768 × 1024 and 834 × 1112; laptop 1280 × 800 and 1440 × 900.
- Every frontend task is tested at no fewer than one width per device, and the result is reported per device (phone, tablet, laptop) in the final report.
- The width checks already written in 4D (the cashier at 1280×720, the member screen at 360×640) remain in force in addition to this rule.
- How to test: Chrome DevTools → Device Toolbar → Responsive, then enter width × height.

**R3. Navigation.**

- Laptop (`xl` and up): a full sidebar (logo + icon + label) on `bg-wulita-surface-warm`.
- Tablet (`md` and `lg`): the sidebar narrows to an icon rail (icons only). Every rail item exposes its label through `aria-label` and through a tooltip that appears on hover and on keyboard focus.
- Phone (below `md`): no sidebar. Use a compact top bar plus a bottom navigation or a drawer. The primary action of a page is never buried inside the drawer.
- Navigation item states use only passing pairs from the 4A contrast table. Default: `--wulita-text-secondary` text and icon on `--wulita-surface-warm` (5.22:1). Hover: `--wulita-primary-soft` background with `--wulita-dark` text (13.64:1). Selected: `--wulita-primary-soft` background with `--wulita-primary-active` text and icon (8.15:1), a 4px left bar in `--wulita-primary` (`border-l-4 border-wulita-primary`), and `font-semibold`. Never `--wulita-primary` text or icons on `--wulita-surface-warm` (4.39:1).

**R4. Phone (< 768px).**

- Every layout is a single column. The product grid has 2 compact columns, statistic cards stack, and forms are one column with the primary button at full width.
- A table either becomes a card list with one card per row (the same `x-ui.table` changes its presentation below `md`), or stays a table inside an `overflow-x-auto` wrapper with a clear scroll hint: a text line such as "Geser ke samping untuk melihat semua kolom." shown only below `md` (a gradient fade is forbidden, A1). Choose per table and apply the choice consistently within an area.
- The member area is the top priority on phones and must be the tidiest on this device.
- The cashier screen on a phone is a fallback: products and cart appear one after the other, and the total panel with the Pay button is always visible as a sticky bar at the bottom of the screen, with the scrolling content reserving the same height (Section 5, rule 5A-4).

**R5. Tablet (`md` and `lg`).**

- A two-column layout when the content truly has two parts. The product grid has 3 columns, and statistic cards have 2 columns.
- The cashier screen is fully functional: the product grid and the cart are visible at the same time, with the cart as a narrower right panel (`md:w-80`; `xl:w-96` is already set in 4D).
- Report tables may be shown whole inside an `overflow-x-auto` wrapper.

**R6. Laptop (`xl` and up).**

- The laptop is the primary device of the owner and the cashier.
- The cashier screen shows two regions at the same time without page scroll: the product grid on the left (4 columns from `xl`, 5 columns from `2xl`) and, on the right, the cart panel + total + Pay button, always visible.
- Dashboard statistic cards use 4 columns. Report tables are shown whole.
- Content width is limited by one consistent container per area layout (e.g. `mx-auto w-full max-w-7xl`); extra space is used for spacing, not for enlarging fonts or cards.

Reference grid classes for R4 through R6:

```html
<div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5"><!-- grid produk --></div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4"><!-- kartu statistik --></div>
```

**R7. On every device.**

- No horizontal scroll except inside an `overflow-x-auto` table wrapper. Check: at every tested width, run `document.documentElement.scrollWidth <= document.documentElement.clientWidth` in the DevTools console; it must return `true`.
- Click targets are at least 44 × 44px on phone and tablet. This refines S8 and does not replace it: the `md` button size (40px) keeps `h-10` only on a laptop-width screen with a fine pointer, written as `h-11 xl:pointer-fine:h-10`; every other interactive element (navigation items, icon buttons, product cards, table row actions) uses `min-h-11 min-w-11`. `[Verified 2026-11-17]` Tailwind 4 compiles the stacked variant `xl:pointer-fine:h-10` into nested `@media (width >= 80rem)` and `@media (pointer: fine)` rules, so a tablet (coarse pointer) keeps 44px even at large widths.
- Body text stays at least 14px: what changes is the number of columns, not legibility.
- The order of importance of the content does not change between devices. Do not hide important information with `display: none` (`hidden`, `max-md:hidden`) only because the device is a phone: rearrange it instead. Allowed: hiding a duplicate presentation of the same information, e.g. the sidebar text labels on the icon rail, whose information stays available through `aria-label` and the tooltip.
- Modals: on a phone a bottom sheet or a simple full-screen layer; on tablet and laptop a centered box. Content and actions are identical. With the native `<dialog>` of `x-ui.confirm-modal` this is one component with breakpoint variants (for example `rounded-t-xl` for the bottom sheet, which reuses the existing 12px radius).
- Shared components have ONE style source with breakpoint variants. Do not create separate components per device (for example no `PhoneCart` next to a `DesktopCart`).
- Full-height layouts use `h-dvh` or `min-h-dvh`, never `h-screen` or `100vh`, because phone browser bars change the visible height. Check: `grep -rnE "h-screen|100vh|min-h-screen" resources` returns nothing.

---

## SECTION 5 — Optimization — Lightweight, Tidy, and Comfortable on Every Device and Hardware Tier

A system that is merely "built and finished" is not acceptable. The system produced under this skill must run lightly on a low-end Android phone, an old tablet, and a low-spec laptop on a slow network. It must look tidy, with not a single element colliding, at every screen size. And it must stay comfortable to use for hours. Every rule in this section is measurable: report numbers, not impressions. The rules are coded 5A-1 through 5E-8 so that reports can cite them. Everything here stays inside the locked palette, tokens, prohibitions, library rules, security rules, and modular rules of the other sections.

### 5A. LAYOUT IS ALWAYS TIDY; NOTHING COLLIDES

**5A-1.** The main layout always uses Flex/Grid with gaps from the spacing scale (S2). `position: absolute` is forbidden for composing the main layout; it is allowed only for badges, dropdowns, tooltips, and overlays that attach to their parent element (the print area in `print.css` is exempt). Check: `grep -rnE "\babsolute\b" resources/views`, then read each hit.

**5A-2.** Every flexible element that contains text is safe from overflow: a flex child uses `min-w-0`, and long text follows a deliberate rule (wrap with `break-words`, truncate with an ellipsis through `truncate` or `line-clamp-2`, or break), chosen per context and applied consistently. Money amounts are never truncated or wrapped (a cut-off amount is a wrong amount): they use `whitespace-nowrap`, and the container makes room for them. Test with the longest realistic data: a long product name, a long member name, and a large Rupiah amount.

**5A-3.** The z-index scale is defined ONCE as tokens, and no other z-index number is written freely. Add these lines inside the existing `:root` block of `tokens.css`:

```css
    /* Skala z-index: satu-satunya nilai z-index yang boleh dipakai aplikasi. */
    --wulita-z-content: 0;
    --wulita-z-sticky: 20;
    --wulita-z-dropdown: 30;
    --wulita-z-drawer: 40;
    --wulita-z-modal: 50;
    --wulita-z-toast: 60;
    /* Tinggi bar tetap/lengket; dipakai juga sebagai padding pengganti agar konten tidak tertutup. */
    --wulita-header-height: 3.5rem;
    --wulita-bottom-nav-height: 4rem;
```

Use them as `z-(--wulita-z-sticky)`, `z-(--wulita-z-dropdown)`, `z-(--wulita-z-drawer)`, and `z-(--wulita-z-toast)`. `[Verified 2026-11-17]` Tailwind 4 compiles `z-(--wulita-z-sticky)` into `z-index: var(--wulita-z-sticky)`. A native `<dialog>` modal is rendered in the browser's top layer and needs no z-index. Check (both must return nothing): `grep -rnE '\bz-(\[|[0-9]|auto|px)' resources` and `grep -rn "z-index" resources | grep -v "resources/css/tokens.css"`.

**5A-4.** Sticky elements (a sticky header, the cashier total panel, a bottom navigation) reserve space equal to their own height inside the content, and never cover content, buttons, or the last table row. Prefer `sticky`, because it stays in the document flow. A `fixed` element needs matching padding on the scroll container, taken from the same tokens: `h-(--wulita-bottom-nav-height)` on the bar and `pb-(--wulita-bottom-nav-height)` on the content, plus `scroll-pt-(--wulita-header-height)` for in-page anchors. `[Verified 2026-11-17]` Tailwind 4 compiles these variable utilities. Check: scroll each page to the very bottom at 390px width; the last row, button, or field is fully visible above any sticky or fixed bar.

**5A-5.** No fixed height on a text or card container whose content can grow, except for elements that must stay fixed, such as the cashier panel. That panel must have its own internal scroll rule (`overflow-y-auto`, with `min-h-0` on its flex parent chain so that it can shrink).

**5A-6.** Spacing between blocks follows the same spacing scale on every page (S2); two different elements never look glued together or overlapping at any width. The visual check at widths 390, 768, and 1280 is part of "done", not an extra.

### 5B. LIGHTWEIGHT ON EVERY HARDWARE TIER AND NETWORK

**5B-1. Performance budget.** An ordinary working page loads as little initial CSS + JS as possible. Target: a total of ≤ 200 KB gzip, excluding product photos. No new JavaScript library without the approval procedure of Section 2. JavaScript and CSS used by only one feature are loaded only on that feature's page (Section 6, `resources/js/modules/`).

- Measure: Chrome DevTools → Network → tick "Disable cache" → filter CSS and JS → add up the transferred sizes. `npm run build` also prints the gzip sizes of the bundled assets, but not the size of Livewire's auto-injected script, so the DevTools total is the number to report.
- The production server serves the hashed assets in `public/build` compressed (gzip or brotli) with long-lived cache headers. Check: `curl -sI -H "Accept-Encoding: gzip, br" <asset URL>` shows a `content-encoding` header.

**5B-2. Icons** are always inline SVG (S10). Icon fonts are forbidden, and loading a whole icon set in order to use a few icons is forbidden.

**5B-3. Product photos** must be optimized before they are displayed: a thumbnail version for the grid/catalog and a large version only for the detail view; WebP when available; a thumbnail file size targeted at ≤ 100 KB; `loading="lazy"` for images below the fold; and `decoding="async"`. Original large photos are never used directly in a grid. Do not lazy-load the images of the first visible row.

- Generate the thumbnail when the photo is uploaded, inside one Action (e.g. `GenerateProductThumbnail`), using PHP's built-in GD extension (`imagescale()` and `imagewebp()`). Do not add an image package without the Section 2 procedure. `[Verified 2026-11-17]` Check `gd_info()['WebP Support']` on the target server; if it is `false`, produce JPEG instead.
- The thumbnail path is derived from the stored file name by convention (the same hash name under `products/thumbs/`), so no extra column is needed unless the task asks for one. Thumbnails follow K11: random server-side names, stored through Storage.
- Check: `find storage/app/public/products/thumbs -size +100k` prints nothing; `grep -rnE '<img\b' resources/views | grep -v 'decoding="async"'` returns nothing (read multi-line tags by hand).

**5B-4. Image dimensions.** Every image has `width` and `height` attributes or an aspect-ratio class (`aspect-square`, `aspect-4/3`), so that the layout does not jump while images load (CLS close to 0). Check: `grep -rnE '<img\b' resources/views | grep -vE '(width=.*height=|aspect-)'` returns nothing (read multi-line tags by hand).

**5B-5. Motion.** Animations and transitions animate only `transform` and `opacity` (cheap on the GPU), last 150–200 ms, have no continuously running animation, and respect `prefers-reduced-motion` (the rule is already in `components.css`).

- Use `transition-opacity` or `transition-transform` with `duration-150` or `duration-200`; color changes on hover and focus apply instantly. This narrows S12, whose 150–200 ms timing still applies. `[Verified 2026-11-17]` The bare `transition` utility used in the S12 wording also animates colors, box-shadow, filter, and backdrop-filter, so it is not used. `animate-spin` on the loading indicator is allowed because it only rotates (a transform).
- Expensive effects are forbidden: `backdrop-filter` or a large blur, layered shadows on many elements, and image filters on large areas.
- Check (both must return nothing): `grep -rnP '(?<![\w-])transition(?:-(?!opacity\b|transform\b|none\b)[a-z]+)?(?![\w-])' resources/views resources/js` and `grep -rnE '(^|[ "])(filter|grayscale|sepia|saturate-|brightness-|contrast-|hue-rotate-|invert)' resources/views`.

**5B-6. Livewire interactions** must feel instant.

- Search uses a debounce of about 300 ms: `wire:model.live.debounce.300ms`. `[Verified 2026-11-17]` In Livewire 4, `.live` has a built-in 150 ms debounce; this rule sets 300 ms. Sensitive searches under K12 are submitted explicitly (Enter or the "Cari" button), not live per keystroke, so that typing does not consume the 30-per-minute limit.
- Long lists always use pagination or lazy loading (never load all rows at once).
- The part that changes is updated as small as possible: split into the subcomponents of Section 6 instead of re-rendering one big component, and wrap third-party DOM in `wire:ignore`.
- Every action that waits for the server shows a loading state (S7).

**5B-7. Database queries** must be economical.

- Eager loading for every relation that is displayed (no N+1; `Model::preventLazyLoading()` from Section 6 catches violations).
- Select only the needed columns on long lists (e.g. `select('id', 'name', 'price')`).
- An index on columns that are searched or filtered often, declared in the migration (Section 6 migration rule). A leading-wildcard `LIKE '%term%'` cannot use a regular B-tree index; for product search prefer a prefix match (`LIKE 'term%'`) or a MySQL FULLTEXT index once the table grows.
- Server-side pagination (`paginate()` or `simplePaginate()`).
- These rules apply even when the demo data is still small: the system is designed for years of data.

**5B-8. Slow connections and weak devices.** The system must stay usable on a slow connection and a weak device. Test the cashier and catalog pages, and login, with Chrome DevTools: Performance panel → CPU 4× slowdown, and Network → Slow 4G. `[Verified 2026-11-17]` Slow 4G is 1.6 Mbps down, 750 Kbps up, and 150 ms RTT, and these two settings are also the Lighthouse mobile defaults. The core flows (login, transaction, viewing the catalog) must not feel stuck or show a long blank screen.

**5B-9. Fallbacks.** A feature that depends on heavy JavaScript (the QR scanner, charts) must have a fallback that works fully without it: manual code input for the scanner (Section 2), and a table or text summary of the same figures for a chart.

### 5C. COLORS AND APPEARANCE THAT ARE COMFORTABLE FOR LONG USE

**5C-1.** Only the locked Wulita palette of 4A applies. Comfort comes from that palette: the ivory background (`--wulita-bg`) is the main page background, not pure white on large areas; text is charcoal brown (`--wulita-dark`); and the amber primary color is an accent and an action color, not something that fills the screen. Pure white (`--wulita-surface`) stays limited to cards and tables as defined in 4A.

**5C-2.** Text contrast meets WCAG AA on every device and in bright light (use inside the shop), including secondary text and badge text. Only the PASS pairs of the 4A contrast table are allowed. The FAIL pairs stay forbidden in every example, badge, chart, hover state, and selected state: `--wulita-primary` text on `--wulita-surface-warm` (4.39:1), `--wulita-success` text on `--wulita-success-soft` (4.44:1), and `--wulita-warning` text on `--wulita-primary-soft` (2.86:1). The replacements already written in 4A apply: text on the warm surface uses a darker variant (e.g. `--wulita-primary-hover`, `#92400E`), and the Gold badge text uses `--wulita-primary-active` (`#78350F`).

**5C-3.** Saturated or bright colors are forbidden on large areas. Large areas always use the calm background and surface colors (`--wulita-bg`, `--wulita-surface`, `--wulita-surface-warm`); strong colors are only for the primary button, statuses, and small accents. `--wulita-primary-soft` and `--wulita-primary-softer` are for badges, highlights, selected rows, and small accent panels, never for page, sidebar, or full-bleed backgrounds.

**5C-4.** No colored text over photos or busy backgrounds; text always sits on a plain token surface.

**5C-5.** Comfortable density. Multi-line text keeps a line-height of at least 1.5. The locked type scale already provides it (`text-base` 16px/24px = 1.5, `text-sm` 14px/24px ≈ 1.71, `text-xs` 12px/20px ≈ 1.67); do not override it with `leading-none`, `leading-tight`, or `leading-snug`. Long reading text uses `text-base` to sit in the 1.5–1.6 comfort range, and its line length is limited (`max-w-prose`, 65ch). Spacing between groups is clear. The cashier screen is designed to be used for 8 hours without tiring the eyes: no glare, no distracting animation, and no surprising layout shifts.

**5C-6.** Focus, hover, and selected states are clearly visible without relying on color alone (WCAG SC 1.4.1): add a line, a weight, or an icon where needed. Example, using only passing pairs: a selected table row gets a `--wulita-primary-soft` background, `--wulita-dark` text (13.64:1), a 4px left bar in `--wulita-primary`, and `font-semibold`; a hovered row gets a `--wulita-primary-softer` background with `--wulita-dark` text (14.65:1).

### 5D. SEMANTICS, ACCESSIBILITY, AND RESILIENCE OF THE DISPLAY

**5D-1.** Use semantic HTML (`header`, `nav`, `main`, `section`, a real `table`), not everything built from stacked `div`s. Keep the DOM depth shallow so that rendering stays light and the layout stays predictable.

**5D-2.** All core functions can be operated with the keyboard and show a visible focus (S9). All buttons and links are real `button` / `a` elements.

**5D-3.** A page stays readable and tidy when images fail to load (the image container keeps its aspect ratio and its ivory background, and the image has an `alt` text), when JavaScript is disabled (for the basic content), and when the data is empty or very large. All four situations are designed, not left to chance.

**5D-4.** Receipt printing uses the separate lightweight source file `print.css` (4A, imported by `app.css`): black on white, with no dependence on screen styles. It stays tiny (`@media print` rules only, no assets, no `@import`) and, inside the print area, it neutralizes screen backgrounds, shadows, and colors so that the receipt prints black on white with nothing from the screen styling.

### 5E. OPTIMIZATION GATE

The eight items below are added to the final checklist (Section 7, C15–C22) and are reported one by one. If a page named here does not exist yet in the project, write `N/A` with the reason; never create a page just to test it.

- **5E-1.** Tested at phone 390, tablet 768, and laptop 1280: no element collides, is clipped, or scrolls horizontally outside the table wrapper (R7 console check + visual check).
- **5E-2.** Tested with the longest realistic product/member names and the largest amounts: no text overflows its container (5A-2).
- **5E-3.** Grid images use compressed thumbnails + lazy loading + an aspect ratio; nothing jumps while loading (5B-3, 5B-4).
- **5E-4.** No N+1 queries on the list pages that were changed; long lists use server pagination. Check: a feature test enables the query log (`DB::enableQueryLog()`), loads the list with 5 rows and again with 50 rows, and asserts the same number of queries.
- **5E-5.** Tested with CPU 4× throttling + Slow 4G for login, cashier, and catalog: the core flows stay smooth and always show a loading state, not a blank screen (5B-8).
- **5E-6.** No animation other than transform/opacity, no large backdrop-filter/blur, and prefers-reduced-motion is respected (5B-5; in DevTools use Rendering → Emulate CSS media feature prefers-reduced-motion).
- **5E-7.** The contrast of all changed text meets WCAG AA, including secondary text and badges, using only the PASS pairs of 4A (5C-2).
- **5E-8.** The Lighthouse score (Mobile mode, catalog and login pages) is targeted at Performance ≥ 90 and Accessibility ≥ 90. If it is not reached, report the actual score with its biggest causes; never claim it was reached without numbers. Run Lighthouse from the Chrome DevTools Lighthouse panel; do not install the Lighthouse CLI into the project (Section 2 procedure).

---

## SECTION 6 — MODULAR CODE: SMALL FILES, SHORT LINES, ONE RESPONSIBILITY

Purpose: every file can be read and explained by the developer in one breath during a presentation. The limits below are hard, not suggestions.

### Hard size limits

| File type | Max lines per file | Max lines per method/function |
|---|---|---|
| Model | 120 | 20 |
| Controller | 150 | 25 |
| Livewire component | 200 | 25 |
| Service/Action | 150 | 30 |
| Blade view/partial | 150 | not applicable |
| CSS/JS module | 150 | 30 per function |

Size rules:

- Lines per file are counted with `wc -l` (including blank lines and comments). Lines per method are counted from the line of the `function` declaration to its closing `}`.
- Maximum line width is 120 characters. Maximum nesting is 3 levels (`if`, `foreach`, `while`, `try`, closure); use an early return or a guard clause.
- FormRequest, Policy, Enum, Form Object, and Export classes follow the Service/Action limits.
- If a file is approaching its limit (90% or more, e.g. a Controller ≥ 135 lines), split it first before adding new content.
- A method name is a verb + a clear object: `calculateTotal`, `processPayment`, `decreaseStock`. Do not use vague names: `process`, `run`, `manage`, `doIt`, `handle2`, `helper`. Exceptions: names required by the framework (`handle`, `__invoke`, `rules`, `messages`, `authorize`, `mount`, `render`, `boot`, `register`, `casts`, `scopeXxx`, Policy methods such as `viewAny` and `update`) and `execute` as the only public method of an Action.
- Check (run it and report the numbers):

```
find app resources routes database tests -type f \( -name "*.php" -o -name "*.js" -o -name "*.css" \) -exec wc -l {} + | sort -rn | head -15
grep -rnE '.{121,}' app routes database tests resources --include=*.php --include=*.js --include=*.css
```

- The length of PHP methods is measured with the script below. Save it outside the repo (e.g. `/tmp/method-length.php`), do not commit it, run `php /tmp/method-length.php app/Actions/*.php | sort -rn | head`, then compare the result with the table.

```php
<?php
foreach (array_slice($argv, 1) as $file) {
    $tokens = token_get_all(file_get_contents($file));
    $line = 1;
    $depth = 0;
    $open = [];
    $pending = null;

    foreach ($tokens as $i => $token) {
        $text = is_array($token) ? $token[1] : $token;

        if (is_array($token) && $token[0] === T_FUNCTION) {
            $next = $tokens[$i + 1] ?? null;
            $next = is_array($next) && $next[0] === T_WHITESPACE ? ($tokens[$i + 2] ?? null) : $next;
            $pending = is_array($next) && $next[0] === T_STRING ? [$next[1], $line] : null;
        }

        if ($text === ';') {
            $pending = null;
        }

        $isCurly = is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true);

        if ($text === '{' || $isCurly) {
            if ($pending && $text === '{') {
                $open[$depth] = $pending;
                $pending = null;
            }
            $depth++;
        } elseif ($text === '}') {
            $depth--;
            if (isset($open[$depth])) {
                [$name, $start] = $open[$depth];
                printf("%4d  %s::%s\n", $line - $start + 1, basename($file), $name);
                unset($open[$depth]);
            }
        }

        $line += substr_count($text, "\n");
    }
}
```

### Architecture layers (must not be skipped)

```
Route
  -> Middleware + Policy
    -> Controller / komponen Livewire (TIPIS)
      -> FormRequest / Validasi
        -> Action / Service (aturan bisnis, satu domain per file)
          -> Model (hanya relasi, scope, cast, accessor sederhana)
            -> Database
```

- A THIN Controller or Livewire component only: holds UI state, calls validation and an Action/Service, then chooses the response. Do not compute totals, decide statuses, or change stock there.
- A Model contains only relations, scopes, casts (the `casts()` method), and simple accessors. A Model does not call a Service/Action and does not contain business rules.

Explicit prohibitions (a violation = not finished):

- **Queries in Blade.** Put `Model::preventLazyLoading(! app()->isProduction());` in `AppServiceProvider::boot()` so that hidden queries through relations are detected, and eager load relations in the component with `with()`. Check: `grep -rnE "[A-Z][A-Za-z]+::(query|where|find|findOrFail|all|first|create)|DB::" resources/views` returns nothing.
- **Business rules in Blade** (computing totals, deciding statuses or levels, deducting stock). Check: `grep -rn "@php" resources/views`; each hit is for display only, with no business arithmetic.
- **Large business rules in a Controller or Livewire component.** Check: file size and content follow the table above; every business calculation lives in `app/Actions` or `app/Services`.
- **The same business logic written again in more than one place.** One Action/Service is called from every place. Check: `grep -rn "calculateTotal\|decreaseStock" app` shows one definition and many calls.

### Required folder structure

- `app/Actions/` — one action per file; the name is a verb + an object (`DecreaseStock`, `ProcessPayment`); one public method `execute`.
- `app/Services/` — one domain per file (e.g. `StockService`, `CheckoutService`).
- `app/Enums/` — all roles, statuses, and methods as Enums (e.g. `Role`, `PaymentMethod`), attached to models through `casts()`. No scattered magic strings. Check: `grep -rnE "(role|status|method) *(===|==|!==|!=) *'" app resources` returns nothing.
- `app/Http/Requests/` and `app/Policies/`.
- `app/Exports/` — one export class per report.
- `app/Livewire/` per application area (e.g. `Cashier/`, `Management/`, `Member/`). The cashier screen MUST be split into separate subcomponents in `app/Livewire/Cashier/`: `ProductGrid`, `CartPanel`, `MemberPicker`, `PaymentPanel`, `ReceiptModal`, assembled by one thin page component and communicating through Livewire events (`$this->dispatch()` + `#[On]`), not through shared properties.
- `resources/views/components/ui/` — shared Blade components (4D), including `icons/`.
- `resources/views/layouts/` — one layout per area.
- `resources/views/partials/` — a partial handles only one visual block.
- `resources/js/modules/` — one JS module per feature, loaded ONLY on the pages that need it through `@vite('resources/js/modules/<nama>.js')` and registered in `input` in `vite.config.js`. No long inline JavaScript in Blade: an Alpine expression in an attribute is at most one line (≤ 100 characters); longer logic becomes a module that registers `Alpine.data()` on the `alpine:init` event.
- `resources/css/` — `app.css` only imports `tokens.css`, `components.css`, and `print.css` (4A).
- `resources/fonts/` — the local Poppins files + `OFL.txt` (4A).

Livewire rules `[Verified 2026-11-17]`:

- Components MUST be class-based: a class in `app/Livewire/` and a view in `resources/views/livewire/`. The default `make:livewire` of Livewire 4 creates a Single File Component, so set `config/livewire.php` to `'make_command' => ['type' => 'class']` or always run `php artisan make:livewire Cashier.ProductGrid --class`. SFC and MFC are forbidden: the size limits and the layer separation above assume a class and a separate view.
- Full-page routes use `Route::livewire('/cashier', \App\Livewire\Cashier\Index::class)` together with the `auth` and role middleware.
- Public properties hold only minimal UI state (the selected ID, a keyword, a quantity) and are treated as user input (K1, K2). Derived data uses `#[Computed]`, not a public property holding a large collection.
- Check: `LC_ALL=C.UTF-8 grep -rlP "\x{26A1}" resources app` returns nothing; every new component has a pair of `app/Livewire/...php` and `resources/views/livewire/...blade.php`.

### Additional rules

1. **Type hints and return types** on all Service/Action methods. `declare(strict_types=1);` in NEW Service/Action files; do not add it in bulk to old files, because it can change behavior (P3).
2. **DRY with brakes.** An abstraction is created at the third repetition, not speculatively. Every new Service/Action must have a one-sentence reason: in the file plan (P2) and as a one-line comment above its class.
3. **Migrations:** one table or one change per file, clearly named (`create_products_table`, `add_barcode_to_products_table`), with a `down()` that truly rolls back. Money columns are whole-rupiah integers (`unsignedBigInteger`); `float` and `double` are forbidden. Unique-code columns use `->unique()`. Check: on the local database, `php artisan migrate:rollback --step=1` then `php artisan migrate` succeeds.
4. **Tests:** every important business-logic change includes or updates a test with at least one success path and one denied/failure path. Livewire components are tested with `Livewire::test()`. `phpunit.xml` points to a dedicated MySQL test database (e.g. `wulita_pos_test`), NOT the working database, so that locking and unique behavior match production. Check: `php artisan test`, and report the pass/fail counts (P4).
5. **Time zone and language:** `config/app.php` uses `'timezone' => 'Asia/Makassar'` (WITA, the time zone of Gorontalo). The "today" range on the dashboard and in reports is computed with this time zone. The Indonesian locale is set in K3. Check: `php artisan tinker --execute="echo now()->timezoneName;"` prints `Asia/Makassar`.

---

## SECTION 7 — CHECKLIST BEFORE DECLARING DONE

Report item by item in the format `C<n>. PASS | FAIL | N/A — evidence`. Evidence is a command + its real result, a file name, or a test name. Do not summarize into "all safe". An item without evidence counts as FAIL; `N/A` must come with a reason.

- [ ] **C1. Libraries:** no new library, or it went through the permission procedure of Section 2 (state the package, the version, and the developer's approval). Evidence: `git diff` on `composer.json`, `composer.lock`, `package.json`, and `package-lock.json`.
- [ ] **C2. Authorization:** server authorization + Policy exist, and the denied access has been tested (K1, K15). Evidence: the name of the DENIED-side test and its result.
- [ ] **C3. Validation:** server validation exists for all new input, with Indonesian error messages (K3). Evidence: the test name and an example of the message that is shown.
- [ ] **C4. Related data:** related data operations use `DB::transaction` (K8); decreasing stock/balance uses `lockForUpdate` where relevant (K9); a double click does not duplicate data (K13). Evidence: the test names and results.
- [ ] **C5. Secrets:** no secrets in code, logs, or reports (K7, K14). Evidence: the results of the K7 and K14 check commands.
- [ ] **C6. Other security:** K4, K5, K6, K10, K11, K12, K16, K17, and K18 were checked on the files touched; state which are relevant and the result, and mark the rest `N/A` with a reason.
- [ ] **C7. UI:** the UI uses the shared tokens and components, with zero items from the AI-slop prohibition list (4A, 4B). Evidence: the results of all relevant check commands of 4A, 4B, and 4C (empty, or each hit justified).
- [ ] **C8. UI states:** the loading, empty, error, and success states have been designed and are visible (S7). Evidence: how to trigger each one, in the manual test steps.
- [ ] **C9. Code size:** the size limits of Section 6 are respected. Evidence: name the largest file and the longest method among the files created or changed (name + number of lines), plus the result of the line-width check.
- [ ] **C10. Structure:** the architecture layers are not skipped; there are no queries or business rules in Blade; Livewire components are class-based; JS modules are loaded only on the pages that need them. Evidence: the results of the Section 6 check commands.
- [ ] **C11. Style and tests:** `vendor/bin/pint --dirty --test` is clean, and the relevant `php artisan test` and `npm run build` pass, OR an honest "not tested" with the reason is written (P4, P7).
- [ ] **C12. Scope and history:** `git diff --stat` contains only files in the plan (P1, P2); there is no TODO, dead code, or commented-out code (P6); commit messages follow P8; no `.env`, `vendor/`, `node_modules/`, or uploaded files are committed.
- [ ] **C13. Old behavior:** if an already working feature was changed, the risk was reported before changing it (P3). Evidence: quote the risk report, or write `N/A — no change to old behavior`.
- [ ] **C14. Manual test steps:** the manual test steps for the developer are written step by step, containing the logged-in role, the URL, the action, and the result that must be visible, including at least one DENIED-path step (P5).
- [ ] **C15. Responsive widths (5E-1):** tested at phone 390, tablet 768, and laptop 1280: no element collides, is clipped, or scrolls horizontally outside the table wrapper. Evidence: the result per device (phone, tablet, laptop, R2) and the R7 console check.
- [ ] **C16. Longest data (5E-2):** tested with the longest realistic product/member names and the largest amounts: no text overflows its container. Evidence: the data used and the result per device.
- [ ] **C17. Images (5E-3):** grid images use compressed thumbnails + lazy loading + an aspect ratio; nothing jumps while loading. Evidence: the thumbnail sizes and the results of the `<img>` check commands.
- [ ] **C18. Queries (5E-4):** no N+1 queries on the list pages that were changed; long lists use server pagination. Evidence: the name of the query-count test and its result.
- [ ] **C19. Slow network and CPU (5E-5):** tested with CPU 4× throttling + Slow 4G for login, cashier, and catalog: the core flows stay smooth and always show a loading state, not a blank screen. Evidence: the observation per page.
- [ ] **C20. Motion (5E-6):** no animation other than transform/opacity, no large backdrop-filter/blur, and prefers-reduced-motion is respected. Evidence: the results of the 5B-5 check commands.
- [ ] **C21. Contrast (5E-7):** the contrast of all changed text meets WCAG AA, including secondary text and badges, using only the PASS pairs of 4A. Evidence: the list of text/background token pairs used, with their ratios from the 4A table.
- [ ] **C22. Lighthouse (5E-8):** the Lighthouse score (Mobile mode, catalog and login pages) is targeted at Performance ≥ 90 and Accessibility ≥ 90; if it is not reached, the actual score is reported together with its biggest causes. Evidence: the real scores; never claim it was reached without numbers.

A task is declared done only when C1 through C22 are PASS or a reasoned `N/A`, and the final report meets the P5 format.
