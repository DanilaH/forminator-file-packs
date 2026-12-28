# File Packs 0.4.3 — directory presentation draft (not published)

**Decision pending.** This is an editorial replacement draft, not the shipped plugin readme. Do not publish, merge into main, tag, or represent 0.4.3 as publicly released yet. If accepted, update the actual `plugin/readme.txt` as a separate controlled change, rebuild and record the new installer checksum and appropriate regression evidence before submission. Current verified installer remains SHA-256 `9263488511225754c6642068e0186524781914a4cb00c98ada4c20b0f1f31d84` (source `ff30a7ba`); see [candidate evidence](RELEASE_0.4.3_CANDIDATE.md). Public directory currently serves 0.4.2.

## Editorial direction

- Lead with the user's repetitive task: collect submissions and uploaded files without opening each entry. Show the output before technical details.
- Pair the opening with the user-approved result-first gallery: composed exact extracted synthetic ZIP tree and native card; raw offline index; native selection; native quick file check; native saved multipart result. The composite is an honest presentation of actual synthetic evidence, not a recreated product UI.
- Acknowledge that a quick export is one ZIP while large batches create independent parts. No invented customer stories, testimonials, ratings, premium upsells or marketing guarantees.
- Actual native evidence covers 13 selected integration jobs (11 single-site and 2 multisite), 9 eligible official 0.4.2 upgrades, focused mobile interaction and independent unattended cron. This is not blanket hosting compatibility. Sample images and archives use synthetic data only.
- Public listing comparison checked 28 December 2026: [Flamingo](https://wordpress.org/plugins/flamingo/) makes its purpose clear by naming the underlying form plugin and work it solves; [WP All Export](https://wordpress.org/plugins/wp-all-export/) leads with simple actions and the resulting file; [Vanquish Upload Files for WooCommerce](https://wordpress.org/plugins/vanquish-upload-files-for-woocommerce/) makes the buyer's use cases concrete. We use the same editorial principles, not their wording or broader commercial claims.

## Exact proposed readme text

```text
=== File Packs for Forminator ===
Contributors: danilah
Tags: forminator, submissions, attachments, export
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Requires Plugins: forminator
Stable tag: 0.4.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Download Forminator submissions with uploaded files without opening each entry. Get one ZIP for small exports, or parts for large batches.

== Description ==

Download Forminator submissions with their uploaded files, without opening each entry. For small exports, get one ZIP with a folder for every submission; large exports are split into separate ZIP parts. File Packs shows which locally stored files are available before you download.

Collect application documents, enquiry uploads or registration files, or pass a batch of submissions to a colleague. Extract the ZIP and open index.html to read the submissions and open their attachments, even without access to the WordPress dashboard.

= Choose. Check. Download. =

* Choose a form, select individual submissions across pages or select all submissions in an applied date range.
* Check which files are available, see missing or unsupported files, and review any omissions before you export.
* Download the ZIP and extract it. Open index.html in your browser to browse its contents.

= Inside each ZIP =

* A folder for each submission, with its details in a readable HTML card and its available attachments together.
* An HTML index linking to the submission cards.
* A CSV register for spreadsheet work and structured JSON for automated processing.
* A warnings file explaining omissions.

Your original submissions and uploaded files stay as they are. File Packs copies files into the archive; it does not move or rename the originals.

= A small export or a larger batch =

Quick export creates one ZIP for up to 100 manually selected submissions, within file and resource limits.

For larger selections or an entire applied date range, use a saved export. Progress is kept on your site, so you can return later. Each ZIP part has its own index and data files, a common batch ID and a numbered filename. Once the task is ready, download the batch summary and the ready parts. You can download a part again within 24 hours of completion.

A saved export will not silently replace your earlier ready export. Save the parts you need before explicitly deleting its server copies or waiting for expiry and cleanup.

= Private, local processing =

The plugin runs on your WordPress site. There is no external export service, account, cloud upload or telemetry. Download access follows WordPress and Forminator permissions. Remote or unavailable files are not fetched; omissions are shown and an incomplete export requires your explicit acceptance.

File Packs for Forminator is an independent project. It is not affiliated with or endorsed by WPMU DEV.

== Installation ==

1. Install and activate Forminator if it is not already active.
2. Go to Plugins > Add New, search for File Packs for Forminator, install it and activate it.
3. Click Open export in the plugin list, or go to Tools > Export Forminator submissions. On supported Forminator submissions screens, you can also use Export this form with attachments or Check this submission’s files to open the relevant selection.
4. Choose a form and submissions, then use Check selected files for a quick export or Check for saved export for a larger batch. Review the checked contents and any warnings.
5. Download the ZIP or start the saved export and download its ready parts and final batch summary. Extract each ZIP separately and open index.html.

Before updating, download ready archives you still need.

= Requirements =

* WordPress 6.5 or later, PHP 8.1 or later, and Forminator installed and active. This release was tested on selected WordPress 6.5.5–7.2 and PHP 8.1–8.6 combinations with Forminator 1.57.1, 1.58.0 and 1.59.1; not every possible combination.
* PHP ZIP support and writable private temporary storage outside public web directories. The default is the system temporary directory. If unavailable, your hosting administrator can configure FILEPAFO_PRIVATE_TEMP_DIR in wp-config.php to a suitable private directory. PHP mbstring is not required.
* Saved, completed, non-spam Forminator submissions and locally stored attachments.

== Frequently Asked Questions ==

= Can I export only certain submissions? =

Yes. Select entries individually or all submissions in an applied date range. Search by exact submission ID, or filter by visible summary and saved file references. Summary and file-reference filters examine at most 500 candidates within the applied period, with a time limit. If asked to narrow the scope, use a shorter date range. Selecting all in the applied period includes the whole period, not just entries shown by the list filters. Forminator's own list filters are not automatically carried over.

= What happens if a file is missing? =

The interface distinguishes saved upload references from verified available files. Missing, unsupported or remotely stored files are reported during checking. An incomplete export requires your explicit acceptance and includes final warnings. You can instead correct the source file yourself and check again. Executable and active-content files, including HTML, SVG and scripts, are excluded with warnings.

= What can I open after downloading? =

Extract the ZIP and open index.html in a browser. Each submission has a request.html card and available attachments. Keep the extracted folder structure together so the links work. You can also open register.csv in a spreadsheet or use data.json in your own tools. No WordPress login is needed to read the exported HTML. There is no native XLSX export.

= How many submissions and files can I export? =

Quick export: up to 100 submissions, 500 attachments, 100 MiB of attachment bytes and 8 MiB of field data per ZIP.

Saved export: each part is bounded by 1,000 submissions, 500 attachments, 100 MiB of attachment bytes and 1 MiB of field data. Manual selections have an expected-count limit of 1,000,000 submissions. All-period tasks have no fixed total submission-count ceiling. Hosting resources, available disk space and task lifetime still limit these exports. A submission too large for a saved part can be exported alone with the quick route if it fits the quick limits.

The parts are independent. Keep them in separate extraction folders. CSV headers reflect the fields present in each part and may differ, so check and align columns before combining them. The final batch summary records actual totals and a part list; for exceptionally large tasks it may show a bounded list. Use the paginated ready-parts list to retrieve every part.

= Can I close the page while a saved export runs? =

Yes. Progress is saved on your site. Background processing uses WordPress cron and depends on your hosting configuration and site visits. Keeping the page open also advances processing. Return to the export page to check progress. Keep the page open during a quick export and download.

= How long do saved exports last? =

Ready parts are available for repeated authorized download for 24 hours after completion. Unfinished tasks expire 24 hours after creation. Expiry blocks access; cron or a later cleanup pass removes temporary files. Your host can also clear temporary storage. If a task is interrupted, check for an existing saved task before starting again.

Upgrading from 0.4.2 preserves compatible ready archives, including their original bytes, names and expiry. They do not receive new batch metadata. Older unfinished tasks require an explicit cancellation and new selection.

Cancelling an unfinished task or deleting a ready one removes only temporary exporter files. It does not delete original submissions, attachments or copies already downloaded to your computer.

= Does it support multisite? =

Yes, exports work separately on each site, following local access permissions. Saved tasks and downloads are restricted to the account and site that created them. There is no combined cross-site export panel. A batch ID identifies parts; it does not grant download access.

= Who can view the exported data? =

The plugin checks Forminator's submission access permissions. Processing takes place on your site, without sending submissions to an external export service. A downloaded ZIP can contain personal information; share it only with intended recipients.

= Which languages are included? =

English is included. Translations use standard WordPress language packs. A separate Russian translation is maintained in the repository; if not available through WordPress, install its PO/MO language pack into wp-content/languages/plugins. Submission values and form labels are exported as stored, not translated.

= Is it a backup, migration or restore tool? =

No. File Packs exports copies of selected submission data and available attachments for offline review or handover. It does not export complete Forminator configuration or every internal field, provide import or restore, or create a transactionally consistent backup of a changing site.

= How do I report a problem? =

Use the plugin's Support forum. Include your WordPress, PHP, Forminator and File Packs versions, the error message, whether it was a quick or saved export, and steps using synthetic data. Do not post real submissions, private attachments, credentials, authorization URLs/nonces, server paths or personal-data archives.

== Screenshots ==

1. Inside a sample ZIP: one folder per submission, with its details and attachments.
2. Browse an offline index of exported submissions.
3. Choose a form, filter the period and select submissions.
4. Check selected files before downloading a ZIP.
5. Large saved exports produce separate ZIP parts and a batch manifest.

== Changelog ==

= 0.4.3 =
* Open File Packs from the Forminator submissions list or an individual entry, without starting an export automatically.
* Keep the current selection while searching for forms. Find submissions by ID or summary and filter by saved file references within a bounded date scope.
* Distinguish saved references from verified available file bytes, including omissions.
* Recover a saved task after an interrupted create or append request without silently duplicating it. Keep a ready predecessor until explicit deletion or normal expiry.
* Number saved ZIP parts with a common batch ID, per-part metadata and a final batch summary.
* Preserve compatible ready 0.4.2 archives after upgrade; require an explicit restart for older unfinished tasks.
* Improve per-site task isolation and native multisite uninstall cleanup.
* Support PHP 8.1 in the tested release matrix and refresh the separate Russian translation.

= 0.4.2 =
* Use a unique prefix for WordPress hooks, admin requests and exporter-owned identifiers. The plugin slug and text domain are unchanged.

= 0.4.1 =
* Use standard WordPress language packs instead of bundled catalogs and manual textdomain loading.
* Verify every AJAX action rejects invalid requests; document offline export styling.

= 0.4.0 =
* Saved large-export tasks, explicit all-period selection, recoverable progress, bounded independent ZIP parts, authorized repeated downloads and task cancellation/expiry.
* At this release, no fixed total submission-count ceiling for large tasks; hosting and per-part resource constraints remain. See the current FAQ for 0.4.3 manual-selection bounds.

= 0.3.5 =
* Simplified selection, compact confirmation and clearer download instructions.
* Optional help and dates are collapsed; environment problems stay visible.

= 0.3.4 =
* Clearer offline index, selection limits, omission guidance and download instructions.
* Optional remembered quick start, automatic single-form choice and leave-page warning during ZIP downloads.

= 0.3.3 =
* Export readiness checks, descriptive dated ZIP names and site-timezone quick periods.
* Session-aware recovery, bounded browser waiting and an explicit stop-waiting action.
* Selection review refreshes with the list; changing selection clears outdated recovery actions.

= 0.3.2 =
* Quick-start instructions, plugin-list export link and selected-submission review.
* Visible operation notifications and direct retry actions.
* Date edits preserve selection until the period is applied.
* Clearer empty states and instructions for opening the exported ZIP.

= 0.3.1 =
* Directory-compatible technical slug and matching translation domain.
* Translation setup runs on init for standalone ZIP installations.
* Automated package metadata, dependency and license checks.

= 0.3.0 =
* Structured data.json preserves stored field values and references actual included attachments.
* Streaming JSON and incremental preview fingerprints avoid large whole-plan allocations.
* Independent JSON/CSV/ZIP validation, escaping stress, write/encoding failures and regression checks.

= 0.2.0 =
* Russian interface and package translations; date visibility on narrow screens.
* Period changes invalidate old selections; clearer retry flow.
* Disk/write failures abort partial exports; memory/time guards and hardened cleanup.
* Expanded compatibility, failure, lifecycle and browser verification.

= 0.1.0 =
* First development build with selection, date filtering, preview, protected local ZIP export and explicit omission warnings.

```
