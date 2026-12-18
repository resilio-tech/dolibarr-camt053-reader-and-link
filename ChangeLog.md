# CHANGELOG CAMT053READERANDLINK FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

## 2.6.1 (unreleased)
### Bug Fixes
- Read the date of an entry written with a time, like `<BookgDt><DtTm>2026-04-18T22:57:47+02:00</DtTm></BookgDt>`. Only the plain date form was read, so such an entry was imported without a date. The day is kept as the bank wrote it

### Tests
- `Camt053FileProcessorTest.php` - an entry is dated on the day the bank wrote, with or without a time

## 2.6.0 (2026-12-17)
### New Features
- Detail the gap in the monthly report. Each account with statements received for the month shows the bank and Dolibarr balances side by side, links to its month screen, and when they differ lists every line of that screen still to reconcile, with its source, date, text and amount. The report only gave the two balances and the gap on one line, so finding where the gap came from meant opening the month screen. Accounts with no statement for the month are listed apart by name, instead of each one reporting a missing closing balance

### Bug Fixes
- Read an invoice reference glued to other text in the transfer message, like `123456FA26020001`. Only a reference separated by a space or a punctuation sign was read, so the entry did not rank the invoice it names

### Tests
- `Camt053UnreconciledTableTest.php` - the monthly report lists what is left to reconcile by date, one row per entry
- `Camt053DocumentReferenceTest.php` - a reference glued to digits or letters before or after it is read

## 2.5.0 (2026-11-05)
### New Features
- The monthly report links each account with unreconciled lines to a reconciliation screen of the whole month, built from every statement archived for it, with the same proposals and confirmation as the screen of a single statement. It linked to the plain list of bank lines, which only showed what was left without a way to settle it

### Tests
- `Camt053ArchivedMonthTest.php` - the month screen gathers the entries of every file of the account once, and the monthly report links to it

## 2.4.2 (2026-11-02)
### Bug Fixes
- Write "To" instead of "From" before the counterparty IBAN of an outgoing entry in the Zulip alert

### Tests
- `Camt053ReviewAlertTest.php` - an outgoing entry names the account it goes to, an incoming one the account it comes from

## 2.4.1 (2026-10-21)
### Documentation
- Ask for a Zulip bot of type incoming webhook in the setup instead of a generic bot

## 2.4.0 (2026-10-20)
### New Features
- Link each document proposed in the Zulip alert to its payment page, prefilled with the date, the amount, the bank account and the transfer mode. Only the reference was given, so paying it meant searching the document and typing everything by hand. An entry in a foreign currency fills the amount in the currency of the document
- Write each entry of the Zulip alert as a list, one line per detail, and keep its whole message. The text was cut at 120 characters, which dropped the references a payer types at the end

### Tests
- `Camt053ReviewAlertTest.php` - the proposals link to their payment page and the message of an entry is not truncated

## 2.3.2 (2026-10-20)
### Bug Fixes
- Work on the first run from the check hour instead of only within it. The scheduler does not fire at regular times, so a run at 10:58 followed by one at 12:03 skipped the whole day and only said "Not a check hour". Each SFTP account now works once from 11:00 on, Swiss time, on the first run that comes, failed logins included, so there is still a single login attempt per day. Running the job from the execute button of the scheduled jobs page always works, so it can be tested at any time of the day

### Tests
- `CheckHourTest.php` - the job works from the latest check hour reached, the one of the day before until the first hour of the day, in Swiss time whatever the season

## 2.3.1 (2026-10-10)
### Security
- Refuse a statement file that declares a document type. The parser substituted entities, and the check on the raw content missed a file encoded in UTF-16, so a crafted file could pull the content of a server file into the parsed statement
- Reconcile only from the submitted confirmation form. The confirmation page also ran on a plain link, without the form token, so a link sent to someone allowed to reconcile could reconcile lines with a statement number of its choice. A bank line already reconciled is no longer moved to another statement either

### Bug Fixes
- Write the italic notes of the Zulip alerts with asterisks. Zulip does not read underscores as italics, so the notes showed up with their underscores

### Build
- Write the release notes once. Publishing a release from GitHub also pushes its tag, which started a second build: that one generated the notes again and appended them to the release. The tag build now creates the release only when there is none yet

## 2.3.0 (2026-10-07)
### New Features
- Read the document references the transfer message carries, and preselect the candidate they name when several Dolibarr lines match one entry on amount and date. The file usually says which invoice was paid, as `FA2602-0001`, with or without the separator of the mask, several of them at a time, buried in whatever text the payer typed, and nothing read it: the dropdown asked for a manual choice the file had already answered. The amount still decides the match, the reference only ranks what it matched, and an entry naming two candidates changes nothing
- Report an entry whose payment is already in Dolibarr with a date further from the bank booking date than the matching tolerance reaches. It used to be listed as an entry that will not be reconciled, which sends someone looking for a movement that is already recorded: the reference the file carries leads to the document, to its payment and to the bank line behind it. A quick action moves the bank line to the date of the statement and reconciles it in one click, and a line already reconciled with another statement is reported without being touched. The date of the payment itself is never rewritten
- Prefill the payment mode with bank transfer on a suggestion whose document carries none. The suggestion comes from a bank statement, so the movement is a transfer, and the four payment pages opened with an empty select to be picked by hand every single time. A mode already set on the document still wins, and each page is passed the parameter it reads: the code for a customer invoice, the dictionary id for the three others
- Record the payment of the document a daily entry names, when nothing is left to decide: one reference, resolving to one open document of the company currency, owing exactly what the bank moved. The payment is booked as a transfer on the value date and its bank line is reconciled with the statement of the run, which is what removes the daily hand entry of every direct debit. Several references, several documents, a foreign currency or an amount that is not the remaining due write nothing and are reported with their reason. Off until an administrator turns it on in the module setup: it is the only thing the module does that moves money without being asked
- Alert Zulip, on every run, about the entries it could not settle. Only the monthly report ever mentioned an entry needing a decision, so one arriving in a daily file waited until the end of the month, or forever when the monthly file carried nothing about it. The message groups them by what has to be decided, names the document and what it still owes when there is one, carries the direction, the amount, the date, the counterparty and the text of the entry, and links each account to its reconciliation screen. A suspected double payment, two distinct movements pointing at one document, is reported as such rather than as a reference resolving to nothing
- The scheduled job takes the daily camt.053 statements and their PDF out of the PostFinance directory by their names, and nothing else: the camt.054 notifications are left alone and the daily and monthly file patterns are gone from the SFTP configuration. Every statement not processed yet is taken, oldest first, so a missed day is caught up on the next run. The PDF is archived beside its statement, same account and same day
- The job runs every hour and works at the hours given as its parameters, 11:00 in Swiss time summer and winter. This seeds new installations only: an existing job has to be set to every hour with `11` as parameter on the scheduled jobs page. The monthly report is gone with the monthly pattern
- A payment in a foreign currency is recorded like any other when it is in the currency of the invoice it names and settles exactly what it owes. A payment in another currency than the invoice is reported instead
- An entry naming no document carries, in the Zulip alert, the open invoices owing its amount and issued on or before its value date, to be checked by hand. On the reconciliation screen, an entry naming an invoice owing another amount offers to pay it with the amount received
- Without Zulip configured, every message the job would have sent is written to the log
- New monthly scheduled job reporting to Zulip, for the previous month, what the fetch job recorded (files, auto-reconciled, ambiguous, unmatched, in error) and, for every open reconcilable bank account, the gap between the Dolibarr balance on the value date and the PostFinance closing balance (CLBD) of the archived statements, along with the bank lines still not reconciled. An account with no closing balance received is flagged, which is how a statement missing from the SFTP server shows up. It runs on the 5th of each month, disabled by default. An existing installation gets the job by disabling and enabling the module again
- Warn on the module setup page when the download is enabled but nothing will run it: the scheduled jobs module is off, or the fetch job is still disabled as it is created. The module looked ready and silently did nothing

### Bug Fixes
- Show the menu entry again on Dolibarr 23 and above. Its condition called `isModenabled()` instead of `isModEnabled()`, and since the fix for advisory GHSA-x3w7-24rq-gvc5, shipped with Dolibarr 23, Dolibarr only evaluates the functions of its own whitelist, compared with the case they are written in. The condition was refused, a refused condition reads as false, and the entry disappeared from the Bank menu with nothing said anywhere. An installation that already carries the refused condition is repaired on the next Dolibarr upgrade, or by disabling and re-enabling the module (#12)
- Read the detail of an entry whatever shape the bank writes it in. `<NtryDtls>` and `<TxDtls>` both repeat in real files, and a repeated tag comes back from the XML round trip as a list: reading straight through the keys then found nothing, so an entry detailing several transactions arrived with no counterparty, no remittance info and no name, and therefore with no internal transfer and no payment suggestion. Transactions spread over several detail blocks are now split like several details of one block, and an entry kept whole because its detail does not reconstruct the group total still carries the counterparty of its first transaction
- Put the caret in the Description field of the transfer confirmation, with its content selected. It is the only field retyped on every transfer
- Give every row of the comparison screen as many cells as its header. Three of the four sections printed one cell short, so the table looked cut wherever an entry needed no dropdown. The header also labelled two different columns "Conciliation", and displayed the entry hash, which is a form key nobody reads
- Archive the statement of a confirmation that reconciled nothing. The bank account was only read from the lines that had just been reconciled, so confirming with every dropdown left empty, or with every entry already reconciled, warned that no account could be determined and left the only copy of the file in the upload directory. The account is now resolved from the IBAN the file carries, as the rest of the module already does
- Archive the statement of a file that carries no entry. A statement with nothing on it is still a statement: the upload redirected straight to the bank statement page and filed nothing, so two real files went through the module without being recorded anywhere. It is archived under its account and its period, and the message says the file carries no entry
- Parse a statement that carries no entry. A single entry-less `<Stmt>` was taken for a list of statements, and the import aborted on a type error before reaching any of the above
- Read the period the file declares (`FrToDt`) and date a statement with it when its entries cannot. Both the interactive and the headless path fell back to the previous month of the creation date, which files a monthly statement delivered in the first days of the next month under the wrong month, and gives an entry-less statement a window it has nothing to do with
- Warn about an IBAN that belongs to no bank account of the current entity even when the statement carries no entry, instead of showing an empty result page with no explanation
- Report a failed archiving as a failed archiving. Both a missing account and a failed move told the user that no bank account could be determined, which is only one of the two
- Add the columns introduced in 2.2.0 on an existing installation when the module is activated again. `archived_path` was only created with the table, so an installation older than 2.2.0 could not record a processed file: every file was processed again on every run and the Zulip links to the reconciliation screen had nothing to open. `host_fingerprint` only reached an installation through a Dolibarr upgrade, which is the only time `dolibarr_allversions.sql` runs

### Tests
- `MenuConditionTest.php` - every condition of the descriptor calls only functions Dolibarr accepts, read exactly as Dolibarr reads them, and existing installations are repaired
- `RecordedPaymentLookupTest.php` - every spelling of the reference is looked for, the lookup stays inside the entity and the statement account, only the documents of the right direction are read, and a line reconciled elsewhere is reported as such
- `Camt053RemoteFileTest.php` - statements and PDFs recognised by their names, everything else left alone, delivery order, and a PDF paired with the statement of its day
- `CheckHourTest.php` - the job works at its hours only, in Swiss time whatever the season
- `PaymentSuggestionLookupTest.php` - an invoice issued after the payment is not proposed, and an invoice the entry names owing another amount is offered with the amount received
- `Camt053ReviewAlertTest.php` - a run with nothing to decide says nothing, an entry carries what it takes to decide without opening the file, entries are grouped by reason and long lists are capped
- `Camt053PaymentRecorderTest.php` - every case that must write nothing, and the remaining due as the amount that counts
- `Camt053FileProcessorTest.php` - the closing balance (CLBD) read from a statement
- `EntityScopeSqlTest.php` - entity scoping of the monthly check totals
- `Camt053DocumentReferenceTest.php` - references read out of surrounding text and markup, the optional separator, several references at once, long digit runs that are not references, and the ranking rules
- `ResultsTableTest.php` - every section prints the cells its header announces, each column is labelled once, and the reconciliation form keys are unchanged
- `Camt053ReconciliationPeriodTest.php` - the period comes from the entries, then from the one the file declares, then from the creation month, and covers every block of a merged statement
- `StatementArchivingTest.php` - both upload paths archive through the same helper, the account is resolved before the file is archived, and the file is moved before it is indexed
- `PaymentSuggestionFinderTest.php` - the transfer mode is prefilled for the four document types when the document carries none, and nothing is passed when it carries one
- `EntryDetailsShapeTest.php` - an entry kept whole still reads its detail, transactions spread over several detail blocks are all read, and a single-transaction entry is unchanged
- `UpgradeScriptTest.php` - a column added after the first release is also added on an existing installation
- `FetchJobWarningTest.php` - the warning appears only with the download enabled, says whether the scheduled jobs module or the job is missing, and stays quiet once the job is active

## 2.2.0 (2026-09-01)

### New Features
- CAMT.052 intraday reports are read alongside CAMT.053 statements. Only entries the bank has booked are reconciled: a pending one can still be dropped, and the count of those left out is reported instead of being silently lost
- The scheduled job now runs every 12 hours, so the intraday report is picked up twice a day and the monthly statement within 12 hours of its delivery. This seeds new installations only, an existing job keeps the frequency stored in its own row
- `statement.php` reopens the reconciliation screen for a statement the job already fetched, with the entries needing a human first. The monthly Zulip report links straight to it, per bank account, so a finance user no longer has to re-upload the file by hand to find what to review
- Drop the fallback bank account from the SFTP configuration. The bank account is always resolved from the IBAN the file carries, because one SFTP directory delivers the files of several accounts, so booking an unresolved statement onto a preset account would file it under the wrong one. An IBAN matching no account is reported to Zulip and the raw file is kept under `unresolved/`
- Downloading is now a setting, off by default: until an administrator turns it on in the module setup, the scheduled job still logs in and lists the remote directory, reporting how many files the patterns target, but downloads nothing, records nothing and deletes nothing. The connection test details the remote layout either way, so the patterns can be validated against a live server before a single file is taken
- The SFTP connection test now reports what the server actually holds: every entry with its size and date, subdirectories included, and for each file whether the scheduled job downloads it, ignores it because it matches no pattern, or cannot reach it because it sits in a subdirectory
- Verify the SSH host key before authenticating. The connection used to accept whatever key the server presented, so anyone able to answer for the host could collect the SFTP credentials. The fingerprint is now compared against the one stored on the account, learned on the first successful connection when the field is left empty, and a change refuses the connection before a single credential is sent, with its own Zulip alert

### Bug Fixes
- Alert Zulip when a fetched statement resolves to no bank account. Only the monthly report ever mentioned an unresolved IBAN, so a daily file carrying one left its entries unbooked with nothing but a syslog line
- Archive the manual upload by content, as the scheduled job already did. Banks reuse a single name for every statement, and the interactive path treated "a file already exists at that path" as "this statement is archived": the newly uploaded file was deleted and last month's copy kept in its place. A failed archiving is now reported to the user instead of only reaching the log
- Require the CSRF token through Dolibarr's own `CSRFCHECK_WITH_TOKEN` instead of a check written in the module. Every writing page declares it before loading `main.inc.php`, so core demands a token on every POST and on every request carrying an `action`, whatever the instance set `MAIN_SECURITY_CSRF_WITH_TOKEN` to, and drops the parameters itself when the token is wrong. `submit.php`, which moves the uploaded file to disk, was not covered at all, and `camt053VerifCsrfToken()` is gone. The upload form declares `uploadform`, so a POST larger than `post_max_size` now gets core's explicit message instead of a bare refusal
- Build the module links from the module path instead of a hardcoded `/custom/` prefix, so the upload form, the confirmation form, the results form and the internal transfer suggestion keep working when Dolibarr serves the module from an alternate directory
- Stop OpenSSL prompting for a passphrase on the terminal when an encrypted private key is read without one. The derivation now fails cleanly instead of waiting on standard input, which in a cron run is nobody
- Drop the unused `temp` data directory from the module descriptor. Dolibarr creates a declared directory as `DOL_DATA_ROOT/<entity>/<dir>`, which is not the `DOL_DATA_ROOT/camt053readerandlink/<entity>/` layout the module actually writes to, so the declaration only ever produced a decoy directory. The directories the module uses are created where they are written

### Build
- Stop the release build from pushing the version bump to main. The push was rejected by the branch protection on every release since v2.0.3, which left the descriptor reporting a version older than the published zip. The descriptor is now bumped in the pull request that prepares a release, and the build refuses a tag that does not match it
- Pass the version bump workflow inputs through the environment and validate the computed version, closing the same shell injection the build workflow was already hardened against
- Realign the module descriptor and this changelog with the published tags: both stopped at `2.0.2-pre2` while v2.0.2 through v2.1.2 were released

### Documentation
- Say which PHPUnit version the suite targets and why a newer one reports the process-isolation annotations as deprecated, so the difference between a local run and the CI matrix stops looking like a defect
- Describe the SSH host key field on the SFTP prerequisites

### Tests
- `Camt053FileProcessorTest.php` - CAMT.052 root detection, booked-only filtering and the pending count
- `EntityScopeSqlTest.php` - entity scoping of the processed-file lookup behind the reconciliation link
- `FilePatternTest.php` - the file pattern selection shared by the cron and the connection test
- `FetchSwitchTest.php` - downloading stays off until the setting is explicitly turned on
- `Camt053HostKeyTest.php` - host key fingerprint normalization and the trust verdict
- `Camt053StatementArchiveTest.php` - the manual upload is archived by content, and stays in place whenever the archiving fails
- `Camt053SshPublicKeyTest.php` - an encrypted key read without a passphrase fails without prompting
- `CsrfTokenTest.php` - every writing page requires the token before Dolibarr loads, and every action link is built with one

## 2.1.2 (2026-07-27)

### Bug Fixes
- Restrict the bank account lookup to the current entity only (#11)
- Scope the transfer entity guard to the current entity, and tighten the scope tests
- Archive cron leftovers under the entity of the SFTP config rather than the browsing one

## 2.1.1 (2026-07-23)

### Bug Fixes
- Split a collective (batch) CAMT.053 booking into one entry per `<TxDtls>` so a grouped salary transfer (one bank debit, one detail line per employee) reconciles against Dolibarr's individual salary bank lines instead of matching nothing. The split is only applied when the detailed amounts reconstruct the group total, otherwise the entry is kept whole
- Read the counterparty name from the ISO-correct related party (creditor for a debit, debtor for a credit, as the counterparty IBAN already did), falling back to the other tag, so an outgoing payment now shows the beneficiary instead of the account owner

### Tests
- `Camt053FileProcessorTest.php` - splitting a collective salary booking into per-transaction entries, and keeping the entry whole when the detail is partial

## 2.1.0 (2026-07-21)

### New Features
- SFTP auto-fetch of CAMT.053 files (PostFinance MFTPF), headless reconciliation and Zulip report
- Payment and internal transfer suggestions for unmatched CAMT.053 entries

### Bug Fixes
- Scope the bank account IBAN lookup to the current entity so a file imported for the wrong entity can no longer reconcile foreign entries (#7)
- Show the related invoice reference and third party in the multi-match reconciliation dropdown (#8)
- Prefill foreign-currency invoice payments in the `multicurrency_amount` field instead of the company-currency field (#9)
- Harden SFTP secret handling and cron parse-failure safety
- Open the supplier invoice payment page with `action=create`, without which it showed no form
- Preselect the statement bank account on every prefilled payment page
- Load Dolibarr bank lines with a backward margin equal to the matcher date tolerance, so a line keyed a day early (typically a manually entered salary or various payment) is matched instead of being ignored. Lines from that margin are matchable but never listed, an in-period line always wins over one from the margin, and a margin line already reconciled to another statement can no longer absorb an entry
- Derive the interactive reconciliation period from the entries the file carries, like the headless path already did: a weekly or daily statement was previously compared against the whole previous calendar month
- Define the missing `verifCsrfToken()` helper (renamed `camt053VerifCsrfToken()`), without which saving the setup, saving an SFTP account and deleting one all raised a fatal error
- Require a CSRF token on the reconciliation confirmation, and gate it on `banque.consolidate` like Dolibarr core instead of `banque.modifier`
- Ignore a bank line selected for several statement entries instead of reporting it reconciled twice, and let an explicit dropdown choice win over an automatic link
- Keep statement entry hashes unique so two identical movements on the same day no longer collapse into one form field, silently dropping an entry
- Survive a self-closed `<AcctSvcrRef/>`, which aborted the whole import with a type error
- Scope the SFTP config read/write, the bank relationship lookups and the CLI runner's user pick to the current entity
- Declare the prerequisites the code actually needs (Dolibarr 17, PHP 7.4, `modBanque`) instead of Dolibarr 11 / PHP 7.0 / no dependency

### Build
- Stamp the version into the module descriptor before packaging, so the published zip no longer ships the previous version number
- Pass workflow inputs through the environment and validate the version string, closing a shell injection from a crafted tag name
- Fix a duplicate `env:` key that made the build workflow file invalid, which silently stopped every workflow run on the repository

### Tests
- `PaymentSuggestionFinderTest.php` - payment link building and currency handling
- `EntityScopeSqlTest.php` - entity scoping of the IBAN and bank-line queries
- `BankRelationshipLookupTest.php` - related document lookup for the reconciliation dropdown
- `DatabaseBankStatementLoaderTest.php` - date window and in/out-of-period flagging
- `Camt053StatementTest.php` - entry hash uniqueness

## 2.0.3 (2026-06-04)

### Bug Fixes
- Archive the statement file under the account the reconciled lines belong to, and keep the ECM index in sync by moving the file before indexing it
- Capture the bank account before reconciliation and skip archiving when no account could be determined, instead of filing the statement under account 0
- Catch `Throwable` in `submit.php` so a PHP 8 error no longer renders a blank page

## 2.0.2 (2026-02-03)

### Bug Fixes
- Check the decoded structure before `parseStructure()` so invalid JSON no longer raises a `TypeError`, and show a message when no entry is found instead of a blank page

## 2.0.1 (2024)

### Bug Fixes
- Fixed file path sanitization
- Fixed relative path error handling

### Documentation
- Added comprehensive README documentation
- Updated code comments

### Maintenance
- Removed unused code
- Added build workflow for automated releases

## 2.0.0 (2024)

### Security Fixes
- **SQL Injection**: Fixed SQL injection vulnerabilities in `statements.php` (bankId, IBAN parameters)
- **XSS**: Fixed cross-site scripting vulnerabilities in `submit.php` (entry names and info not escaped)
- **XXE Protection**: Added XML External Entity (XXE) protection in `Camt053FileProcessor.class.php`
- **File Upload Security**: Added MIME type validation and filename sanitization
- **CSRF Protection**: Replaced `$_SESSION['newtoken']` with `newToken()` function
- **Path Traversal**: Added validation to prevent directory traversal attacks in file paths
- **Information Disclosure**: Removed `var_dump()` calls, replaced with proper logging

### New Features
- Complete refactoring with new class-based architecture
- Redirect to bank statement when all entries are reconciled
- Added PHPUnit test suite with comprehensive tests

### New Classes
- `Camt053Entry.class.php` - Model representing a single bank statement entry
- `Camt053Statement.class.php` - Model representing a complete bank statement
- `Camt053FileProcessor.class.php` - Secure XML parser with XXE protection
- `BankStatementMatcher.class.php` - Logic for comparing file and database entries
- `DatabaseBankStatementLoader.class.php` - Secure database access layer
- `BankEntryReconciler.class.php` - Bank reconciliation operations
- `BankRelationshipLookup.class.php` - Invoice/payment relationship lookups

### Tests
- `Camt053EntryTest.php` - Tests for entry model
- `Camt053FileProcessorTest.php` - Tests for XML parsing including XXE protection
- `BankStatementMatcherTest.php` - Tests for matching algorithm
- `fixtures/sample_camt053.xml` - Sample CAMT.053 file for testing

### Improvements
- Better separation of concerns (MVC-like architecture)
- Improved error handling with proper logging
- Type hints and PHPDoc documentation
- Backward compatibility with existing code

## 1.15.0 (2024)

### Maintenance
- Removed debug print_r calls

## 1.14.0 (2024)

### Bug Fixes
- Fixed bank object handling
- Fixed multiple bank account support
- Fixed multiple statement merging
- Fixed date input handling

## 1.11.0 (2024)

### Bug Fixes
- Various error corrections
- Fixed amount comparison
- Removed salary import feature
- Fixed numeric date parsing

## 1.10.0 (2024)

### Bug Fixes
- Fixed entry date null handling
- Fixed error handling
- Added "already linked" status

## 1.2.0 (2024)

### Bug Fixes
- Fixed missing CAMT.053 entries reading
- Fixed date handling from database

## 1.0.0 (2024)

### Initial Release
- CAMT.053 file upload and parsing
- Bank statement matching by amount and date
- Reconciliation workflow
- Support for multiple bank accounts
