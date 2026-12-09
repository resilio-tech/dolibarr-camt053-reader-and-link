# CAMT.053 Reader And Link, module specification

What the module must do, and what it must never do. Any change that breaks a
rule below is a regression, whatever the reason.

---

## 1. Purpose

Import a CAMT.053 statement or a CAMT.052 intraday report (ISO 20022) coming
from **one bank**, match its entries against the Dolibarr bank lines of the
matching account, and reconcile them (`num_releve` + `rappro`). The file is then
archived under the bank account so it shows on the Dolibarr statement page.

Two entry points, same rules:

- **Manual**: upload from the module page (`index.php` > `submit.php` > `confirm.php`).
- **Automatic**: cron fetching files over SFTP (`Camt053CronRunner`). The job
  runs every hour and works once from each hour given as its parameters, in
  Swiss time whatever the season: 11:00. Each SFTP account works on the first
  run from that hour on, so a run that misses the hour itself does not lose the
  day, and is left alone until the next hour comes. Started without parameters,
  or with the execute button of the scheduled jobs page, it works at once. It takes, out of the PostFinance directory, only the daily
  camt.053 statements (`camt.053_*.xml`) and their PDF (`REP_*.pdf`), every
  one not processed yet, oldest first, so a missed day is caught up on the next
  run. Everything else, camt.054 notifications included, is left alone.
  Downloading is off until an administrator sets `CAMT053_SFTP_FETCH_ENABLED`
  from the module setup. With the switch off the job still logs in and lists
  the remote directory, and reports how many statements and PDFs it would take,
  but downloads nothing, records nothing and deletes nothing. The connection
  test reports the remote layout either way, with what the job does with each
  file. The job is created disabled. While the switch is on and the job is not
  active, or the scheduled jobs module is off, the module setup says so, since
  nothing would ever run.

---

## 2. Entities

The rules that matter most, because Dolibarr shares nothing by default and the
module must not invent sharing.

| Situation | Expected behaviour |
| --- | --- |
| File whose IBAN belongs to an account of entity 2, user on entity 1 | Nothing is found. No reconciliation, no archiving. The user is warned (`Camt053IbanNotInCurrentEntity`) |
| File whose IBAN belongs to an account of entity 2, user on entity 2 | Reconciled and archived in the accounting of entity 2 |

Consequences:

- Every bank account and bank line lookup uses `getEntity('bank_account', 0)`.
  The `0` is mandatory: the default `1` adds the entities that share the element
  through multicompany, which would let entity 1 reach an account of entity 2.
- Archiving goes through `$conf->bank->dir_output` and `ecm_files` on
  `$conf->entity`. This is correct **because** the lookup is strict: the account
  entity and the browsing entity are always the same one.
- Uploaded files and cron leftovers are stored under
  `DOL_DATA_ROOT/camt053readerandlink/<entity>/`, never in a directory shared by
  several entities. The cron takes that entity from the SFTP config it is
  processing, not from `$conf->entity`, since `fetchAll()` follows the sharing
  configured for the config table.
- The module is activated per entity. Its menu entry lives in `llx_menu` with
  `entity = $conf->entity`, so it must be enabled from each entity that needs it.

**Never** widen a lookup to reach an account outside the current entity, and
never route a write towards another entity.

---

## 3. Reconciliation

Must:

- Match on amount and value date, with a tolerance of 1 day.
- Reconcile, out of a CAMT.052 intraday report, only the entries the bank has
  booked (`<Sts>BOOK`, in either spelling). A pending entry can still be dropped
  by the bank, so it is left out, and the number left out is reported. Every
  entry of a CAMT.053 statement is kept, whatever its status.
- Report as ambiguous, never reconcile automatically, when several Dolibarr
  lines match one CAMT entry. The user chooses in a dropdown. When the text of
  the entry names the document behind exactly one of the candidates, that one is
  preselected: the file said which document was paid. Every other candidate
  stays offered, and an entry naming two of them preselects nothing.
- Split a collective booking (grouped salary transfers) so each underlying
  transfer can be matched on its own.
- Report an entry whose payment is already recorded in Dolibarr, further from
  the booking date than the tolerance reaches, as exactly that. The document the
  file names leads to its payment and to the bank line behind it. The quick
  action offered moves the two dates of the bank line, which is what the
  matching compares, and never the date of the payment, which is an accounting
  date. A line already reconciled with another statement is reported, never
  moved.
- Take the period from the entries the file carries, then from the period it
  declares (`FrToDt`), and only then from the previous month of the creation
  date, which is a guess. The period decides which Dolibarr lines are compared
  and, through its end date, the statement number the file is filed under.
- Stay idempotent: a file already processed leaves the database unchanged.
  The cron tracks this in `llx_camt053readerandlink_processedfile` keyed on
  `(file_hash, entity)`.

Must not:

- Reconcile an ambiguous entry by picking one candidate, beyond preselecting the
  single one the file names, which stays visible and changeable.
- Reconcile anything on a reference alone. The amount is what matches; a
  reference only ranks candidates the amount already matched.
- Reconcile a pending entry read from an intraday report.
- Book a statement on a fallback account when its IBAN resolves to nothing.
  There is no fallback account: the bank account always comes from the IBAN the
  file carries, since one SFTP directory delivers the files of several accounts.
  An unresolved IBAN is reported (see §6), never guessed.
- Reconcile a line that already carries a `num_releve`.
- Touch anything when parsing fails. The file is neither recorded as processed
  nor deleted from the SFTP server, so the next run retries it.

---

## 4. Payment suggestions

For an entry present in the file but absent from Dolibarr, the screen offers a
one-click action:

- debit: unpaid supplier invoice, expense report or social charge
- credit: unpaid customer invoice
- counterparty IBAN belonging to another company account: internal transfer

Filtered by entity and currency, compared on the remaining due amount, so
partial payments work. A foreign currency invoice is prefilled through the
`multicurrency_amount_<id>` field, not the company currency one.

These are suggestions. The module opens a prefilled page, it never records a
payment on its own, with the single exception below.

### Automatic recording

Off until an administrator sets `CAMT053_AUTO_PAYMENT_ENABLED`. It is the only
thing the module does that writes a money movement nobody asked for, so it is
opt-in, and it only runs in the scheduled job.

A payment is recorded only when nothing is left to decide:

- the text of the entry names exactly one document reference
- it resolves to exactly one open document of the entity, in the direction of
  the movement: a credit settles a customer invoice, a debit a supplier one
- the entry is in the currency of that document, which may be a foreign one
- the amount of the entry is exactly what the document still owes

The payment is recorded as a bank transfer on the value date of the entry, in
the currency of the document, and the bank line it creates is reconciled with
the statement of the run.

**Never**, whatever the setting: split one entry across several documents,
record a partial payment, record on an amount that is not the remaining due,
record a payment in another currency than the document, or record anything for
a reference resolving to more than one document. Each of those writes nothing
and is reported with its reason.

An entry naming no document is never recorded. The open documents owing its
amount, issued on or before its value date, are proposed in the alert and on the
reconciliation screen, for a human to check. An entry naming a document owing
another amount offers, on the screen, to pay that document with the amount
received.

---

## 5. Archiving

- Target: `<bank dir_output>/<account id>/statement/<num_releve>/`, the exact
  directory the Dolibarr statement page reads.
- The PDF of a daily statement goes beside it, in the same directory, once the
  statement is archived: same account, same delivery day in the file name.
  Until then it stays on the server.
- Move the physical file **first**, index it in `ecm_files` afterwards. Indexing
  first leaves an orphan row pointing at a missing file, and Dolibarr then
  refuses a manual attachment claiming the file already exists.
- Identify by content, not by name: banks reuse a single remote name for every
  statement, so a same named file holding different content gets its own copy.
- Archive whatever the file reconciled, including nothing. A statement carrying
  no entry, or one whose entries were all reconciled already, is a valid
  statement and belongs on the bank statement page like any other. The account
  it is filed under is the one its IBAN resolves to, never one read from the
  lines that happened to be reconciled.
- No bank account resolved means no archiving. The upload is kept and the user
  is warned (`StatementFileNotArchived`), the file is never silently dropped.
- The cron records where it archived each file, which is what lets the
  reconciliation screen be reopened later from a link.

---

## 6. Reporting

A file nobody can act on must reach a human, not just the log:

- A statement whose IBAN resolves to no bank account raises a Zulip alert on
  **every** run, not only for the monthly file.
- Every alert about entries links to `statement.php` per bank account, so
  whoever reads it opens the entries still needing a decision instead of
  re-uploading the file.
- A failed SFTP login raises its own alert, because three of them lock the
  PostFinance account.
- Every run, whatever the file, alerts on the entries it could not settle,
  grouped by what has to be decided: a document already paid, an amount that is
  not what the document still owes, a reference matching several documents or
  none, several references in one movement, a foreign currency, and an entry
  matching no bank line at all. One message per SFTP config per run, each group
  capped, each account linking to its reconciliation screen. A file that failed
  to parse says nothing to Zulip: it is retried on the next run, and announcing
  a retry twice is noise.
- Without Zulip configured, every message is written to the log instead, so a
  run can be followed on an instance that has no Zulip.
- A monthly job (`Camt053MonthlyCheck`) reports the previous month to Zulip,
  whether a monthly file arrived or not: what the fetch job recorded, and for
  every open reconcilable account of the entity with statements archived for
  the month the bank lines still not reconciled and the gap between the
  Dolibarr balance on the value date and the PostFinance closing balance (CLBD)
  read from the archived statements. A gap comes with the lines of the month
  still to reconcile, as listed by `month.php`, the reconciliation screen of
  the account over the month built from every statement archived for it, which
  each account links to. An account with no closing balance for the month is
  reported as such. Accounts with no statement archived for the month are
  listed by name only.
- An alert reports. It never reconciles and never pays.

---

## 7. Security

- XXE protection on every parse. External entities are disabled and declarations
  are rejected.
- `.xml` extension and MIME type checked on upload.
- Path traversal guard on the file path travelling between `submit.php` and
  `confirm.php`: it must resolve inside the entity upload directory.
- `statement.php` reads a file off disk, so it reopens only a path that resolves
  inside the bank document directory or the entity upload directory, and only
  from a tracking row of the current entity.
- CSRF token required on every writing page, through Dolibarr's own check: the
  page defines `CSRFCHECK_WITH_TOKEN` before loading `main.inc.php`, which makes
  core demand a token on every POST and on every request carrying an `action`,
  whatever the instance set `MAIN_SECURITY_CSRF_WITH_TOKEN` to, and drop the
  parameters itself when the token is wrong. The module implements no check of
  its own, so every link carrying an `action` is built with `newToken()`.
- Rights: `banque->lire` to read, `banque->consolidate` to reconcile, which is
  what Dolibarr core requires for the same operation.
- SFTP secrets (private key, passphrase, password, Zulip API key) are encrypted
  at rest with `dolEncrypt`/`dolDecrypt`, read with the `none` filter, and the
  private key is never rendered back in the edit form.
- A single SFTP login attempt per run: PostFinance locks the account after three
  failures.
- The SSH host key is verified before authenticating, never after. An account
  carrying no fingerprint records the one it first meets; once recorded, a
  server presenting another key is refused before a single credential reaches
  it, and the refusal raises its own Zulip alert. The fingerprint is only ever
  written on an account that has none: a key change is what the check exists to
  refuse, so it is cleared by hand once the bank has confirmed it.

---

## 8. Out of scope

The module does not:

- create or modify bank accounts
- record payments, invoices or transfers by itself, beyond the one certain case
  of section 4, which an administrator has to turn on
- move data between entities
- handle formats other than CAMT.053 and CAMT.052
- take, from the SFTP directory, anything but the daily camt.053 statements and
  their PDF

---

## 9. Conventions

- No explanatory comments in the code. Only the doc blocks required by the
  Dolibarr coding standard.
- No em dash anywhere, including code and commit messages.
- English in the code, the tests and everything published on GitHub.
- Every fix comes with a PHPUnit test under `test/phpunit/`, runnable without a
  Dolibarr database (the Dolibarr functions used are stubbed).
- A condition string Dolibarr evaluates for us (menu `enabled` and `perms`, the
  `test` of the scheduled job) calls only the functions of its `dol_eval`
  whitelist, spelled exactly as that list spells them. Since the fix for
  advisory GHSA-x3w7-24rq-gvc5, shipped with Dolibarr 23, anything else is
  refused, and a refused condition reads as false: the entry disappears with
  nothing said anywhere.
