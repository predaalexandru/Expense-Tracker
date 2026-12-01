# Audit migrări și recuperare – MySQL 8

Acest document descrie riscul DDL-ului în mai multe instrucțiuni din migrările existente și procedura de recuperare. Nu înlocuiește backup-ul sau verificarea DBA și nu autorizează modificări pe o bază de date de producție.

## Migrări vulnerabile la stare parțială

Migrările financiare de mai jos execută `Schema::create(...)`, apoi una sau mai multe instrucțiuni `ALTER TABLE ... ADD CONSTRAINT ... CHECK (...)`. Fiecare `ALTER` este o instrucțiune DDL separată.

| Migrare | Tabel | Instrucțiuni `ALTER` ulterioare |
| --- | --- | ---: |
| `2026_11_30_091335_create_accounts_table.php` | `accounts` | 1 |
| `2026_11_30_093945_create_categories_table.php` | `categories` | 2 |
| `2026_11_30_133112_create_recurring_transactions_table.php` | `recurring_transactions` | 6 |
| `2026_11_30_135815_create_transactions_table.php` | `transactions` | 4 |
| `2026_11_30_143632_create_transfers_table.php` | `transfers` | 4 |
| `2026_11_30_150051_create_budgets_table.php` | `budgets` | 2 |
| `2026_11_30_155352_create_budget_notification_states_table.php` | `budget_notification_states` | 1 |

Un eșec după crearea tabelei sau între două instrucțiuni `ALTER` poate lăsa tabela creată cu zero sau doar o parte dintre constrângeri. Migrarea nu este înregistrată ca finalizată până când `up()` nu se termină. O rerulare standard poate eșua imediat la `Schema::create` deoarece tabela parțială există deja.

Există și migrări care creează mai multe tabele în `up()` prin comenzi separate:

- `0001_01_01_000000_create_users_table.php`: `users`, `password_reset_tokens`, `sessions`.
- `0001_01_01_000001_create_cache_table.php`: `cache`, `cache_locks`.
- `0001_01_01_000002_create_jobs_table.php`: `jobs`, `job_batches`, `failed_jobs`.

Un eșec între aceste comenzi poate produce același tip de problemă: schema există parțial, dar migrarea poate lipsi din tabela `migrations`.

## Diferențe între MySQL 8 și SQLite

- MySQL 8.0 oferă DDL atomic la nivelul unei instrucțiuni suportate pentru InnoDB. Aceasta nu face atomică o succesiune de `CREATE TABLE` și mai multe `ALTER TABLE`; DDL-ul poate încheia implicit tranzacția activă.
- Constrângerile `CHECK` sunt aplicate începând cu MySQL 8.0.16. Migrările financiare le omit când driverul nu este `mysql`.
- Testele SQLite nu execută ramurile MySQL cu `CHECK`, deci succesul lor nu dovedește aplicarea constrângerilor MySQL.
- Laravel/SQLite poate reconstrui tabela la modificarea cheilor externe; comportamentul, blocarea și atomicitatea nu sunt echivalente cu DDL-ul InnoDB.

## Procedură de recuperare după eșec

1. Oprește rerularea automată și identifică exact baza, versiunea serverului și migrarea eșuată. Nu folosi `migrate:fresh`, `db:wipe` sau rollback pe o bază care poate conține date.
2. Fă backup verificat înainte de orice remediere.
3. Compară tabela `migrations` cu `information_schema.tables`, `information_schema.table_constraints` și `SHOW CREATE TABLE` pentru fiecare tabelă implicată.
4. Verifică dacă tabela parțială conține date sau este referită de alte tabele. Nu o șterge doar pentru că migrarea nu apare în tabela `migrations`.
5. Pe o bază temporară/disposable, recreează baza și rerulează toate migrările pentru a valida codul corectat.
6. Pe o bază cu date, aplică numai constrângerile lipsă după validarea datelor și schema exactă. Înregistrează migrarea ca finalizată numai după ce schema corespunde integral rezultatului așteptat și operația este documentată de administratorul bazei.

O migrare nouă ulterioară nu repară automat o migrare anterioară eșuată: Laravel încearcă mai întâi migrarea lipsă, iar aceasta poate eșua la `CREATE TABLE`. Pentru viitoarele migrări nepublicate, soluția este un `up()` reluabil care detectează tabela și constrângerile deja existente și adaugă numai pașii lipsă. Migrările deja distribuite trebuie tratate conform istoricului fiecărui mediu; nu se editează fără o strategie de compatibilitate și deployment.

## Migrări de remediere din această etapă

Migrările noi sunt:

- `2026_12_01_083630_cleanup_orphaned_authentication_records.php`: elimină tranzacțional numai sesiuni cu `user_id` fără utilizator și tokenuri cu email fără utilizator. `down()` este intenționat ireversibil, fiindcă aceste rânduri orfane nu pot fi reconstruite.
- `2026_12_01_083635_add_user_foreign_key_to_sessions_table.php`: adaugă FK `sessions.user_id → users.id ON DELETE CASCADE`.
- `2026_12_01_083639_add_user_foreign_key_to_password_reset_tokens_table.php`: adaugă FK `password_reset_tokens.email → users.email ON DELETE CASCADE ON UPDATE CASCADE`.
- `2026_12_01_083700_replace_accounts_account_type_check_with_case_sensitive_constraint.php`: verifică versiunea DB și valorile existente, apoi înlocuiește CHECK-ul printr-un singur `ALTER TABLE` cu comparație binară `CAST(... AS BINARY)`.

Curățarea orfanilor este tranzacțională și are loc înaintea cheilor externe. Cheile externe sunt separate, câte una per migrare; în MySQL/InnoDB fiecare operație ALTER este atomică separat. `down()` pentru curățarea rândurilor orfane nu poate restaura datele șterse.

Aplicarea și rollback-ul acestor migrări trebuie rulate numai pe baza MySQL 8 izolată, cu numele `expense_tracker_mysql8_test`; baza MariaDB existentă nu este un mediu de test pentru acest audit.
