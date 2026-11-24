# Modular Task App Migration Guide

This guide describes the task app's modular monolith and how to extend it with independently owned feature modules.

The goal is not to turn every class into a module or to introduce microservices. Keep one Laravel application, database, deployment, and authentication system. Organize code around business capabilities, define clear module ownership, and provide explicit integration points where modules need one another.

## 1. Principles

1. **Start from the existing application.** Inventory the current routes, models, tables, Livewire components, policies, jobs, and shared UI before moving files. Preserve behavior unless a behavior change is explicitly requested.
2. **Use a modular monolith.** Modules are code and ownership boundaries inside the same Laravel app, not independently deployed services.
3. **Give every business concept one owner.** A module owns its entity, database schema, actions, policies, and lifecycle rules. Other modules consume it through a deliberate API or integration.
4. **Keep shared infrastructure small.** Authentication, the app shell, common UI primitives, and truly cross-cutting infrastructure can remain outside feature modules. Do not make a generic `Common` or `Core` dumping ground.
5. **Prefer explicit integration over hidden coupling.** Cross-module calls, events, contracts, and persistence relationships should be discoverable and tested.
6. **Move incrementally.** Extract one capability at a time, keep routes working, and run focused tests after each slice.
7. **Do not abstract speculatively.** Extract shared code when real duplication or a stable shared responsibility exists.

## 2. Suggested application structure

Keep Laravel's conventional application folders for the host shell and framework bootstrapping. Put business capability code in `app/Modules`.

```text
app/
├── Modules/
│   ├── Task/
│   │   ├── Actions/
│   │   ├── Contracts/
│   │   ├── Events/
│   │   ├── Jobs/
│   │   ├── Livewire/
│   │   ├── Models/
│   │   ├── Policies/
│   │   ├── Providers/
│   │   ├── Services/
│   │   ├── database/migrations/
│   │   ├── resources/views/
│   │   ├── routes.php
│   │   └── config.php
│   ├── Notes/
│   └── Quiz/
├── Models/                 # host identity and framework-level models, if shared
├── Providers/              # application providers
└── Support/                # small, genuinely cross-cutting application services

resources/
├── views/
│   ├── layouts/            # shared application shell
│   ├── components/         # shared presentation components
│   └── partials/
└── css/

config/
database/
routes/
tests/
```

Adjust names and file placement to established conventions in the host app. A module does not need every directory above; create only the parts it actually uses. Keep module-owned views, routes, migrations, and configuration inside that module where practical.

### Current application boundary

The existing task product is one module: `app/Modules/Tasks`. It owns projects, shelves, trays, tasks, cuts, tags, workbenches, time tracking, and blueprints, including their actions, models, observers, factories, feature views, routes, migrations, and feature configuration.

The host retains Laravel bootstrapping, authentication and the `User` model, settings, shared layouts and generic UI, and framework-level providers. `TasksServiceProvider` explicitly loads the module's routes, views, migrations, configuration, Livewire pages/components, and anonymous Blade components. The provider is registered in `bootstrap/providers.php`.

Notes is an implemented sibling module at `app/Modules/Notes`. It owns note and folder models, their schema and lifecycle, its routes and Livewire pages, while the host shell provides navigation and the shared Markdown renderer/editor assets. Its provider is explicitly registered in `bootstrap/providers.php`. Future capabilities should follow the same sibling-module pattern; keep cross-module calls deliberate and do not move existing Task behavior or create a separate deployment.

### What belongs where

| Responsibility | Owner |
|---|---|
| Login, registration, user identity, global permissions | Host application/authentication |
| Global layout, sidebar/header shell, design tokens | Host presentation layer |
| Tasks, task-specific rules, task policies and queries | Task module |
| Notes, folders, Markdown content, ownership and trash lifecycle | Notes module |
| Quizzes, attempts, generation, grading and quiz settings | Quiz module |
| Generic mail/queue/cache integrations used by the app | Existing application infrastructure, only when genuinely shared |
| A feature-specific widget, action, or job | The module that owns the feature |

Do not move framework configuration or authentication into a feature module merely to make the folder look self-contained. Conversely, do not leave business rules in global controllers or Livewire components just because they are already there.

## 3. Plan the migration before moving code

Create a short inventory before implementation:

- Current routes and their route names/middleware.
- Models, tables, relationships, and which feature owns each concept.
- Livewire components and views; note whether components are single-file or class/view based.
- Actions, services, jobs, notifications, policies, and authorization rules.
- Shared layout, sidebar, header, navigation, and reusable UI components.
- Existing tests and important workflows.
- Existing feature-to-feature dependencies, including direct model imports and database relations.

Draw a simple ownership map. For example:

```text
Tasks owns: Task, task status, assignment, task-specific policies.
Notes owns: Note, NoteFolder, tags on notes, note search and visibility.
Quiz owns: Quiz, QuizQuestion, QuizAttempt, generation settings and grading.
Host owns: User, authentication, shared layout and module navigation.
```

Resolve ambiguous ownership before moving files. A feature should not have two competing models or two independent implementations of the same business rule.

## 4. Extract one module at a time

For each business capability:

1. Pick a bounded feature slice with a working end-to-end behavior.
2. Move its model and business logic under `app/Modules/<Module>`.
3. Keep the existing route URLs/names and authorization behavior stable unless a change is needed.
4. Put request-independent business operations into module actions/services; keep Livewire components responsible for UI state, validation presentation, authorization invocation, and calling those operations.
5. Put module routes and views in module-owned files and register them through the app's provider/bootstrap pattern.
6. Give the module its own factories and tests.
7. Update references and tests together; do not leave compatibility classes or duplicate implementations indefinitely.
8. Run focused tests, then broader tests after the migration slice is stable.

Avoid a large “move everything” rewrite. A safe migration changes one boundary at a time while the application remains runnable.

## 5. Module boundaries and dependencies

### Ownership rules

- A module owns its model/table schema and lifecycle rules.
- A module may expose a small public API: contracts, actions, query services, or events.
- Other modules should not edit another module's tables with ad hoc queries or duplicate its business rules.
- Keep internal classes private by convention. Treat only documented contracts and public actions as supported integration points.
- Avoid circular module dependencies. If A calls B and B calls A, move the shared workflow to a host-level orchestrator or redesign around events/contracts.

### Module registration

Use the project's existing provider registration convention. Each module provider may:

- Register its view namespace and Livewire namespace.
- Load its named routes and migrations.
- Bind module contracts to implementations.
- Register policies and morph maps only when it owns those integration decisions.
- Contribute navigation entries through the host's defined navigation API.

Do not scan the filesystem and auto-register arbitrary classes unless the app already has a well-tested convention for that. Explicit registration is easier to debug.

### Namespacing

Use stable, unique names:

- PHP namespace: `App\Modules\Notes`, `App\Modules\Taskss`, etc.
- Route names: `notes.*`, `tasks.*`, `quiz.*` (or the established module prefix).
- View namespace: `notes::`, `tasks::`, `quiz::`.
- Table prefixes when appropriate for avoiding collisions and clarifying ownership.
- Livewire aliases consistent with the installed Livewire version and current app conventions.

Do not assume Livewire registration or SFC syntax is identical across major versions. Check installed package versions and existing working components first.

## 6. Shared UI across modules

The host app should own the shared visual shell. Individual modules should own their feature screens and feature-specific widgets.

### Shared shell

Keep these in the host presentation layer:

- Main authenticated layout and guest layout.
- Header, sidebar, responsive navigation container, user menu.
- Global page width/spacing conventions and theme tokens.
- Shared toast/flash presentation.
- Common navigation registration and active-route behavior.

Modules should not create their own competing app layouts for ordinary authenticated pages. Their pages should use the host layout through the app's chosen layout convention.

### Shared components

Use a shared component only when its visual and behavioral contract is genuinely common. Examples include:

- A consistent page header or section heading.
- A standard empty-state panel.
- A common confirmation dialog.
- A reusable loading/error presentation.
- A consistent form field wrapper when it improves on the installed component library.

Put reusable app-wide components in the host's shared component location (for example `resources/views/components`). Keep a component inside its module when it is specific to that feature, even if it is reused by several pages in that module.

Before creating a component:

1. Search for an existing Flux component or shared project component.
2. Reuse it if it satisfies the interaction and accessibility needs.
3. If repeated markup is only cosmetic or appears once, keep it local.
4. If multiple modules need the same presentation, move it to the shared UI layer and define its inputs clearly.
5. Do not make a generic component with a large number of flags to accommodate unrelated screens.

Use the installed Flux edition and existing project conventions. Keep styling consistent with the shared Tailwind theme and dark-mode behavior. Do not duplicate raw Flux wrappers in every module if a stable shared component can express the common pattern.

### Navigation contribution

Keep the sidebar/header markup in one host-owned location, but do not hardcode every module's links into unrelated feature pages.

Use one explicit navigation contribution mechanism:

- A central navigation config, or
- A host navigation registry/interface populated by registered module providers.

Each item should have a label, named route or URL, icon, optional permission/visibility rule, and active-route matching rule. Render the same entries in desktop and mobile navigation from the same data source. This prevents links from drifting between responsive layouts.

Only register links for enabled modules/routes. Do not render a link to a route that is disabled or unavailable. Check authorization before exposing privileged links; route authorization remains mandatory even if a link is hidden.

## 7. Cross-module entities and relationships

A module can use another module's entity without taking ownership of it. First decide how tightly coupled the relationship should be.

### Decision guide

| Need | Prefer |
|---|---|
| Same database, stable direct dependency, and referential integrity is important | Explicit foreign key/relationship, with the dependency documented and tested |
| One feature can refer to several kinds of source entity | Polymorphic relation, with a controlled morph map and clear deletion rules |
| The consumer should work with different host implementations or should not know a concrete model | Contract + repository/adapter |
| Historical behavior must not change when the source changes or is deleted | Store a snapshot/value copy in the consumer-owned record, alongside a source reference if useful |
| Consumer only needs to react to a source lifecycle event | Domain event/listener, not a direct write to the source module's tables |

Do not use polymorphism only to avoid making a decision. Polymorphic IDs generally cannot have a conventional foreign key, so define and test cleanup behavior. If only one source type can ever exist and strong referential integrity matters, a normal foreign key may be simpler.

### Example: Quiz uses Notes

The Notes module owns `Note`, note authorization, folders/tags, search, and note lifecycle. The Quiz module owns quizzes and stored source snapshots.

The integration can be structured as:

1. Quiz defines a small `QuizSource` contract for the capabilities it needs: title, Markdown body, and URL.
2. Quiz defines a `QuizSourceRepository` contract for user-scoped lookup and search.
3. The host/Notes integration provides an adapter that resolves only notes the current user can access and excludes trashed notes where required.
4. The host binds the repository contract/alias and configures the `note` morph type to the host Note model.
5. The Notes model may implement `QuizSource` and use a Quiz-owned concern only if that relationship is an intentional public integration. Otherwise the host adapter can own the relationship wiring.
6. Quiz creation resolves the note through the repository, then stores a snapshot of its title/body/hash so later edits do not silently rewrite an existing quiz.
7. Define source deletion and soft-delete behavior explicitly. For example: soft delete can preserve the relationship but make the source unavailable; permanent deletion can detach the source reference while retaining the quiz snapshot.

The Quiz module must not reach into `Notes\Note` directly when the contract is intended to keep it host-independent. The Notes module must not own or modify Quiz internals. Test the integration both with the real Notes adapter and with a fake source implementation.

### Avoid duplicate ownership and accidental cascades

- Do not copy a note row into a second “quiz notes” table just to make Quiz independent. Snapshot only the fields needed for historical correctness.
- Do not cascade-delete consumer-owned records unless the business rule explicitly says the consumer record has no value without the source.
- Do not let a source model's deletion event silently delete quizzes, tasks, or other module data.
- For cross-module pivots, decide which module owns the relationship and its attach/detach rules.
- For shared tags or categories, choose a single owning module or a deliberate shared taxonomy capability; do not create a second tag system in each consumer.

## 8. Database, migrations, and configuration

- Keep each module's migrations close to its schema owner and load them through the established provider pattern.
- Use explicit table names/prefixes where that is part of the project convention.
- Add foreign keys and indexes based on actual ownership and query patterns.
- Keep migrations reversible and portable across the databases the app supports.
- Never let a migration in one module quietly rewrite another module's schema. Use an explicit integration migration or have the owning module provide the needed column/relationship.
- Use config files for environment-backed settings; application code should read `config()`, not call `env()`.
- Put module route prefix, middleware, source bindings, model allowlists, and feature switches in clear configuration.
- Do not add a package or dependency just to support the module layout.

When migrating existing data, create an explicit, repeatable migration/import plan. Preserve IDs only if collision-free and necessary; otherwise map old IDs to new IDs. Validate row counts, ownership, relationships, soft-delete state, timestamps, and hashes before removing old tables or code.

## 9. Routes, authorization, validation, and UI boundaries

- Use named routes and `route()` rather than hardcoded paths in links.
- Apply authentication middleware consistently; each module must also enforce resource-level authorization.
- A hidden sidebar link is not authorization. Protect every page, action, and data query.
- Scope queries by the authenticated user/tenant before rendering, not only in the UI.
- Validate all Livewire action input on the server, including IDs and nested settings.
- Resolve cross-module entities through a repository/contract that applies current-user access rules.
- Keep database reads and business decisions out of Blade templates. Prepare data in the Livewire component/action/query service.
- Present validation errors, empty states, loading states, and domain failures distinctly; do not silently pretend a failed operation succeeded.

## 10. Events and workflows across modules

Use a direct public action/contract call when a module synchronously needs a result. Use events when a module announces something that other modules may independently respond to.

Examples:

- `NoteUpdated`: Quiz may mark linked snapshots stale; Tasks may create a reminder.
- `TaskCompleted`: notifications or reporting may react without changing Task's completion rules.

Guidelines:

- Events describe completed domain facts, not generic implementation steps.
- Keep the owning module responsible for its transaction and invariants.
- Define whether listeners run synchronously or after commit.
- Make queued listeners idempotent and handle retries.
- Avoid using events as an obscure RPC mechanism with hidden return values.
- Do not add an event for a single local method call that is clearer as a direct call.

## 11. Testing strategy

Test module behavior at several levels:

1. **Unit tests:** pure parsing, calculations, state transitions, and value objects.
2. **Module feature tests:** module routes, authorization, database persistence, Livewire UI behavior, jobs, and failure cases.
3. **Contract tests:** a fake implementation proves a consumer depends on the public contract rather than a specific host model.
4. **Integration tests:** the real cross-module adapter, real model relationship, lifecycle rules, and user scoping.
5. **Workflow tests:** cover important user journeys from the UI through persistence and background jobs.

Use factories and named states for realistic, readable test setup. Keep seeded demo data separate from tests. Fake external AI, HTTP, email, and queue integrations so test runs are deterministic. Verify both success and meaningful failure/authorization cases.

After each migration slice:

- Run the narrowest affected test files.
- Run formatting and static analysis required by the repository.
- Run the full suite before removing old implementations or declaring a module boundary stable.
- Verify route names, layouts, navigation links, and responsive UI still work.

## 12. Adding a module to this task app

1. Define the new capability's ownership and any dependency on the Task module.
2. Create `app/Modules/<Name>` with only the directories the feature needs.
3. Keep its models, actions, views, routes, migrations, and feature configuration inside that module where practical.
4. Add a service provider that explicitly loads those resources and registers any integration points.
5. Register the provider in `bootstrap/providers.php`; module registration is explicit, not filesystem-scanned.
6. Preserve host authentication and shared UI, and keep existing route names and behavior stable unless a change is intentional.
7. Add focused tests for the module and its real integration boundaries, then run the relevant suite and static/style checks.
8. Document the module's owner, public integration surface, and lifecycle rules.

## 13. Definition of done for a module extraction

- Ownership and dependencies are documented.
- The module has a clear public integration surface and no accidental circular dependencies.
- Existing user-facing behavior and named routes are preserved or intentionally changed.
- Module-owned schema, policies, factories, tests, views, and routes are in their agreed locations.
- Shared UI is reused rather than cloned; module-specific UI remains local.
- Cross-module references have documented authorization, soft-delete, permanent-delete, and snapshot behavior.
- Focused tests, relevant integration/contract tests, and the full suite pass.
- No stale duplicate implementation or imports remain.
- Setup, configuration, and manual testing instructions are current.
