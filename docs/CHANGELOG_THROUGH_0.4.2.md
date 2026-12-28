# File Packs historical changelog through 0.4.2

Version history preserved from the previously verified 0.4.3 readme (source `ff30a7ba88c88c01ea6ff6ca9656cd4e98332248`). This archival document does not assert that those older releases are current or extend current compatibility. Current limitations and 0.4.3 changes are in the directory candidate and [release evidence](RELEASE_0.4.3_CANDIDATE.md).

## 0.4.2
* Use a unique prefix for WordPress hooks, admin requests and exporter-owned identifiers. The plugin slug and text domain are unchanged.

## 0.4.1
* Use standard WordPress language packs instead of bundled catalogs and manual textdomain loading.
* Verify every AJAX action rejects invalid requests; document offline export styling.

## 0.4.0
* Saved large-export tasks, explicit all-period selection, recoverable progress, bounded independent ZIP parts, authorized repeated downloads and task cancellation/expiry.
* At this release, no fixed total submission-count ceiling for large tasks; hosting and per-part resource constraints remain. See the current FAQ for 0.4.3 manual-selection bounds.

## 0.3.5
* Simplified selection, compact confirmation and clearer download instructions.
* Optional help and dates are collapsed; environment problems stay visible.

## 0.3.4
* Clearer offline index, selection limits, omission guidance and download instructions.
* Optional remembered quick start, automatic single-form choice and leave-page warning during ZIP downloads.

## 0.3.3
* Export readiness checks, descriptive dated ZIP names and site-timezone quick periods.
* Session-aware recovery, bounded browser waiting and an explicit stop-waiting action.
* Selection review refreshes with the list; changing selection clears outdated recovery actions.

## 0.3.2
* Quick-start instructions, plugin-list export link and selected-submission review.
* Visible operation notifications and direct retry actions.
* Date edits preserve selection until the period is applied.
* Clearer empty states and instructions for opening the exported ZIP.

## 0.3.1
* Directory-compatible technical slug and matching translation domain.
* Translation setup runs on init for standalone ZIP installations.
* Automated package metadata, dependency and license checks.

## 0.3.0
* Structured data.json preserves stored field values and references actual included attachments.
* Streaming JSON and incremental preview fingerprints avoid large whole-plan allocations.
* Independent JSON/CSV/ZIP validation, escaping stress, write/encoding failures and regression checks.

## 0.2.0
* Russian interface and package translations; date visibility on narrow screens.
* Period changes invalidate old selections; clearer retry flow.
* Disk/write failures abort partial exports; memory/time guards and hardened cleanup.
* Expanded compatibility, failure, lifecycle and browser verification.

## 0.1.0
* First development build with selection, date filtering, preview, protected local ZIP export and explicit omission warnings.
