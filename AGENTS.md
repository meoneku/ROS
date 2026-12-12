# ROS (Restaurant Order System) - Agent Guidelines

## Project Overview

ROS is a multi-branch dine-in (post-paid) restaurant ordering web application built with Laravel 13 (PHP 8.3), Blade, Tailwind CSS v4, and MySQL (SQLite in-memory for PHPUnit tests).

Core capabilities:
- Static table QR ordering protected by Method 1 (First-Order Approval + Device Verified Session Lock + Anomaly Guard).
- Multi-branch operations with customizable global brand identity and per-branch overrides.
- Database-driven custom RBAC with editable role names, role permission checklists, per-user grant/revoke overrides, and branch scoping.
- Calm Neo-Brutalism UI with custom Thermal Kitchen Ticket page-transition skeleton animation.

## Coding and Writing Rules (Mandatory)

1. **No em-dash or en-dash characters**: Never write em-dash (`U+2014`) or en-dash (`U+2013`) in code, comments, UI copy, Blade templates, `AGENTS.md`, or `docs/`. Use `-`, `|`, `/`, or `:` instead.
2. **Sparse single-line neutral comments only**:
   - Do not write PHPDoc blocks, multi-line comment headers, decorative banners, or routine HTML/Blade comments.
   - Use single-line comments (`// ...` in PHP/JS, `/* ... */` single-line in CSS) only for special, non-obvious, or rarely used logic (such as overnight operating hours, HMAC device binding, or stepped skeleton keyframes).
   - Keep comment tone neutral without emphasis or exclamation marks.
3. **Calm Neo-Brutalism UI**:
   - Never use purple, violet, indigo, or fuchsia colors.
   - Never use CSS gradients (`linear-gradient`, `radial-gradient`, `bg-gradient-*`).
   - Reuse components in `resources/views/components/` instead of duplicating markup.
4. **Reusability and Zero Dead Code**:
   - Keep business logic inside `app/Services/` and `app/Models/` rather than duplicating logic across controllers.
   - Remove unused files, routes, imports, and views immediately when refactoring.
5. **Custom RBAC Enforcement**:
   - Never hardcode role names or enum checks in controllers, routes, or views.
   - Always authorize via `$user->hasPermission(...)` / `$user->hasAnyPermission(...)` using keys defined in `app/Support/PermissionCatalog.php` and enforce branch scope via `AuthorizesBranchAccess` and `ResolveActiveBranch`.

## Local Commands

```powershell
# Build frontend assets
npm run build

# Run automated test suite (uses SQLite in-memory via phpunit.xml)
php artisan test

# Migrate and seed MySQL (requires running MySQL service and database ros_db)
php artisan migrate:fresh --seed

# Inspect registered application routes
php artisan route:list --except-vendor
```

## Documentation Reference (`docs/`)

When starting a fresh context window or resuming on a different machine, read `docs/` first:
- `docs/README.md` - Index, prerequisites, setup, and verification commands.
- `docs/01-architecture-and-security.md` - Method 1 anti-prank flow, device lock, anomaly guard, and multi-branch isolation.
- `docs/02-database-and-rbac.md` - MySQL schema, RBAC data model, permission catalog, and seeded accounts.
- `docs/03-ui-ux-and-skeleton.md` - Calm Neo-Brutalism tokens, component catalog, and Thermal Kitchen Ticket skeleton loader.
- `docs/04-implementation-log.md` - Implementation history, file inventory, and handoff checklist.
