AGENTS.md — Expense Tracker

1. Project purpose
   Build a secure, maintainable, responsive personal finance application named Expense Tracker.

The application allows authenticated users to manage:

- Financial accounts
- Income and expenses
- Categories and subcategories
- Transfers between accounts
- Monthly budgets
- Recurring transactions
- Financial dashboards and reports
- Personal preferences and notifications
  This repository is the source of truth. Inspect its current contents before making changes.

2. Approved technology stack
   Use the following stack unless the project owner explicitly approves a change:

- Laravel 13
- PHP 8.3 or newer
- MySQL 8+
- Laravel Blade for server-rendered pages
- Tailwind CSS 4 for styling
- Alpine.js for lightweight browser interactions
- Vite for frontend assets
- Laravel Fortify for authentication backend, with custom Blade views
- Chart.js for charts
- Lucide icons (use a consistent supported integration)
- PHPUnit or Pest, following the test framework already installed
  Do not introduce React, Vue, Inertia, Livewire, Bootstrap, or a separate SPA unless explicitly requested.

Before installing or upgrading dependencies:

1. Inspect composer.json and package.json.
2. Check compatibility with Laravel 13 and PHP 8.3+.
3. Explain why the dependency is needed.
4. Ask for approval before adding a new package.
5. General engineering principles

- Follow Laravel conventions and the existing repository structure.
- Prefer simple, readable, maintainable solutions over unnecessary abstractions.
- Use dependency injection and constructor or method injection where appropriate.
- Keep controllers thin.
- Put complex business operations in dedicated action/service classes.
- Use Form Request classes for non-trivial validation.
- Use Eloquent relationships and query scopes where appropriate.
- Use database transactions for operations that must succeed or fail atomically.
- Avoid duplicated business logic.
- Use enums or constants for finite domain values when appropriate.
- Use decimal database columns for monetary amounts. Never use floating-point types for money.
- Store timestamps consistently and handle the user's timezone at presentation/input boundaries.
- Use pagination for potentially large lists.
- Add database indexes for frequently filtered and joined columns.
- Do not add abstractions without a concrete need.

4. Architecture and suggested directory organization
   Use Laravel's standard structure. Add these folders only when they are needed:

- app/Actions/ — focused business operations
- app/Enums/ — transaction and domain enums
- app/Http/Controllers/ — web controllers
- app/Http/Requests/ — request validation
- app/Models/ — Eloquent models
- app/Policies/ — authorization policies
- app/Services/ — reusable domain services
- resources/views/layouts/ — application layouts
- resources/views/components/ — reusable Blade components
- resources/views/dashboard/
- resources/views/accounts/
- resources/views/transactions/
- resources/views/categories/
- resources/views/budgets/
- resources/views/reports/
- resources/views/settings/
  Do not create every suggested directory in advance. Create folders as features are implemented.

5. Domain rules
   Users and data ownership

- Every private financial record must belong to a user, directly or through an owned parent record.
- Never trust a user ID supplied by the browser for ownership.
- Derive ownership from the authenticated user.
- Scope reads, updates, deletes, exports, and aggregates to the authenticated user.
- Use policies or equivalent authorization checks for resource access.
- Prevent insecure direct object references (IDOR).
  Accounts
- An account belongs to one user.
- Suggested account types: cash, bank, savings, credit_card, and other.
- Account balance must be derived from the opening balance and its ledger activity, or maintained through a rigorously tested ledger strategy.
- Do not silently edit historical transaction amounts when an account is edited.
- Account currency must be explicit.
  Transactions
- Initial transaction types: income and expense.
- A transaction belongs to a user and an account.
- A transaction may belong to a category.
- Store amount using DECIMAL, never FLOAT or DOUBLE.
- Amount must be positive; direction is represented by the transaction type.
- Store transaction date separately from created/updated timestamps.
- Validate that the selected account and category belong to the authenticated user.
- Use database transactions when creating, updating, or deleting a transaction if related records or cached balances are affected.
- Preserve an audit-friendly history where practical; do not silently rewrite financial history.
  Transfers
- Model transfers separately from income and expenses.
- A transfer has a source account, destination account, amount, date, and owner.
- Source and destination must be different accounts owned by the same user.
- A transfer must not be counted as income or expense in spending/income reports.
- If accounts use different currencies, do not implement implicit conversion. Defer cross-currency transfers until exchange-rate rules are designed.
  Categories
- Support income and expense categories, with optional subcategories.
- A category's type must match the transaction type.
- Prevent deleting a category that is still referenced unless transactions are reassigned or a safe archival strategy is implemented.
- Seed sensible default categories only when the user has no categories; do not duplicate them on repeated seeding.
  Budgets
- A budget belongs to a user and a category, with a defined month and year.
- Budget categories must be expense categories owned by that user.
- Enforce uniqueness for the intended budget period/category combination.
- Calculate actual spending from eligible expense transactions only.
- Transfers and income must not count toward expense budget consumption.
- Clearly define whether budget calculations use transaction date and document that rule.
  Recurring transactions
- Store recurrence configuration separately from generated transactions.
- Prevent duplicate generation for the same recurrence occurrence.
- Use scheduled jobs only after the recurrence rules and timezone behavior are tested.
- A generated transaction must retain a reference to its recurrence definition for traceability.
- Do not generate future transactions without an explicit, tested policy.
  Currency
- For the first release, use one base currency per user and require financial accounts to use that currency.
- Do not sum different currencies in a single total.
- Design currency conversion as a later feature requiring stored exchange rates and clear conversion dates.

6. Suggested database entities
   The initial schema should be designed around:

- users
- accounts
- categories (including nullable parent_id for subcategories)
- transactions
- transfers
- budgets
- recurring_transactions
- Laravel notification tables if database notifications are used
  Suggested important fields (refine after reviewing requirements):
  accounts
- id
- user_id
- name
- type
- currency
- opening_balance as DECIMAL
- is_active
- timestamps
  categories
- id
- user_id
- parent_id nullable
- name
- type (income or expense)
- color nullable
- icon nullable
- is_default
- timestamps
  transactions
- id
- user_id
- account_id
- category_id nullable
- type (income or expense)
- amount DECIMAL
- description nullable
- transaction_date
- notes nullable
- timestamps
  transfers
- id
- user_id
- from_account_id
- to_account_id
- amount DECIMAL
- transfer_date
- description nullable
- timestamps
  budgets
- id
- user_id
- category_id
- amount DECIMAL
- month
- year
- timestamps
  recurring_transactions
- id
- user_id
- account_id
- category_id nullable
- type
- amount DECIMAL
- description nullable
- frequency
- starts_on
- ends_on nullable
- next_run_at nullable
- is_active
- timestamps
  Do not treat this suggested schema as permission to create all tables immediately. First present the finalized ERD/schema proposal and obtain approval.

7. Security requirements

- Use Laravel authentication and authorization features.
- Protect all private routes with authentication middleware.
- Verify resource ownership on every read/write/export operation.
- Use policies for accounts, transactions, budgets, categories, and transfers.
- Validate all incoming data server-side.
- Use CSRF protection for web forms.
- Escape user-generated output in Blade; do not use raw HTML output for user content.
- Protect against mass assignment by defining $fillable or $guarded deliberately.
- Never expose .env, secrets, API keys, database credentials, or private logs.
- Never commit .env or production credentials.
- Do not weaken password, session, or authentication settings for convenience.
- Use rate limiting for login and other sensitive endpoints.
- Use secure cookies and HTTPS in production.
- Do not run destructive commands or modify production data.
- Do not run migrate:fresh, db:wipe, schema:drop, or equivalent destructive commands unless the project owner explicitly requests it and confirms the target environment.

8. UI and UX requirements

- Build a clean, modern, professional personal-finance interface.
- Use Tailwind CSS 4 utility classes and reusable Blade components.
- Use Alpine.js only for small client-side interactions.
- Ensure responsive layouts for desktop, tablet, and mobile.
- Provide accessible labels, keyboard focus states, and sufficient contrast.
- Provide loading, empty, validation-error, and success states.
- Use confirmation dialogs for destructive actions.
- Use consistent formatting for currency, dates, percentages, and negative values.
- Do not communicate financial status by color alone.
- Dashboard cards and charts must use data scoped to the authenticated user.
- Avoid excessive animation and unnecessary visual effects.

9. Testing and quality
   For every feature:

- Add tests for successful behavior.
- Add validation tests.
- Add authorization tests, especially cross-user access attempts.
- Add edge-case tests for amounts, dates, empty results, and boundaries.
- Test monetary calculations with decimal-safe assertions.
- Test that transfers are excluded from income/expense totals.
- Test that reports and budgets are scoped to the authenticated user.
- Run relevant tests after implementation.
- Run formatting/static checks if configured.
- Report commands run and their results honestly. Never claim tests passed if they were not run.

10. Git workflow

- Inspect git status before making changes.
- Never overwrite or discard user changes.
- Work on a feature branch for substantial features when appropriate.
- Keep changes focused and reviewable.
- Do not commit, push, merge, or force-push unless explicitly requested.
- Before finishing, summarize changed files and show important diffs.
- Never rewrite Git history without explicit approval.

11. Codex workflow
    For every non-trivial task:
1. Inspect the relevant existing files and repository state.
1. Explain the current implementation and constraints.
1. Propose a short implementation plan.
1. Identify migrations, routes, models, controllers, views, and tests that may change.
1. Wait for approval before broad or potentially destructive changes.
1. Implement in small, coherent steps.
1. Run targeted tests and report the results.
1. Summarize changed files, behavior, risks, and any manual steps.
   For exploratory requests, do not modify files.

For implementation requests, do not expand scope beyond the approved task.

Explain project decisions and summaries in Romanian. Write source code, identifiers, commit messages, and technical comments in English unless requested otherwise. 12. Initial development roadmap
Implement in this order:

1. Repository inspection, Laravel 13 bootstrap, environment setup, and base layout.
2. Authentication, registration, password reset, email verification, and profile settings.
3. Database foundation, user preferences, and default categories.
4. Accounts and opening balances.
5. Income and expense transactions, validation, filtering, pagination.
6. Transfers between accounts.
7. Dashboard totals and charts.
8. Monthly category budgets and budget progress.
9. Recurring transaction definitions and safe scheduled generation.
10. Reports, date filters, and CSV export.
11. Notifications and user preferences.
12. Security review, authorization tests, responsive UI review, and deployment documentation.
    Do not implement the entire roadmap in one large change. Complete and test one milestone at a time.
