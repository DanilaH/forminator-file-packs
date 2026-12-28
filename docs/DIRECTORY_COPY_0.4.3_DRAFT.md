# File Packs 0.4.3 — directory presentation draft (not published)

**Decision pending.** This is an editorial replacement draft, not the shipped plugin readme. Do not publish, merge into main, tag, or represent 0.4.3 as publicly released yet. If accepted, update the actual `plugin/readme.txt` as a separate controlled change, rebuild and record the new installer checksum and appropriate regression evidence before submission. Current verified installer remains SHA-256 `9263488511225754c6642068e0186524781914a4cb00c98ada4c20b0f1f31d84` (source `ff30a7ba`); see [candidate evidence](RELEASE_0.4.3_CANDIDATE.md). Public directory currently serves 0.4.2.

## Editorial direction

- Lead with the user's repetitive task: collect submissions and uploaded files without opening each entry. Show the output before technical details.
- Pair the opening with the user-approved result-first gallery: composed exact extracted synthetic ZIP tree and native card; raw offline index; native selection; native quick file check; native saved multipart result. The composite is an honest presentation of actual synthetic evidence, not a recreated product UI.
- Acknowledge that a quick export is one ZIP while large batches create independent parts. No invented customer stories, testimonials, ratings, premium upsells or marketing guarantees.
- Actual native evidence covers 13 selected integration jobs (11 single-site and 2 multisite), 9 eligible official 0.4.2 upgrades, focused mobile interaction and independent unattended cron. This is not blanket hosting compatibility. Sample images and archives use synthetic data only.
- Public listing comparison checked 28 December 2026: [Flamingo](https://wordpress.org/plugins/flamingo/) makes its purpose clear by naming the underlying form plugin and work it solves; [WP All Export](https://wordpress.org/plugins/wp-all-export/) leads with simple actions and the resulting file; [Vanquish Upload Files for WooCommerce](https://wordpress.org/plugins/vanquish-upload-files-for-woocommerce/) makes the buyer's use cases concrete. We use the same editorial principles, not their wording or broader commercial claims.

Official [readme size guidance](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/#file-size) warns that files over 10 KB can fail to parse. The final directory text is 9693 UTF-8 bytes and its short description is 138 characters; historical entries were preserved separately in [the archived changelog](CHANGELOG_THROUGH_0.4.2.md). WordPress.org assets are shared across versions, so none of these assets or texts should be published until the matching approved release is submitted together.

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

Collect application documents, enquiry uploads or registration files, or hand a batch to a colleague. Extract the ZIP and open index.html to read submissions and open attachments without access to the WordPress dashboard.

= Choose. Check. Download. =

* Choose a form, an optional date range and individual submissions, or all submissions in the applied period.
* Check which files are available and review any omissions.
* Download the ZIP, extract it and open index.html.

= What's inside =

* One folder per submission, with its details in a readable HTML card and its available attachments.
* An HTML index linking to the cards.
* A CSV register for spreadsheets and structured JSON data.
* A warnings file explaining omissions.

Original forms, submissions and uploaded files stay unchanged. The plugin copies available file bytes into its archive; it does not move or rename originals.

= Quick and saved exports =

Quick export makes one ZIP for up to 100 manually selected submissions, within file and resource limits. For larger selections or all submissions in an applied period, use a saved export. Progress is kept on your site, so you can return later. Each ZIP part has its own index and data files, a common batch ID and a numbered filename. Download the parts and final batch summary when ready.

An earlier ready saved export is not silently replaced. Save the parts you need before explicitly deleting its server copies or waiting for expiry and cleanup.

= Private, local processing =

Processing happens on your site, without an external export service, account, cloud upload or telemetry. Access follows WordPress and Forminator permissions. Remote or unavailable files are not fetched; omissions are shown and an incomplete export requires your explicit acceptance.

File Packs for Forminator is an independent project, not affiliated with or endorsed by WPMU DEV.

== Installation ==

1. Install and activate Forminator.
2. Go to Plugins > Add New, search for File Packs for Forminator, install and activate it.
3. Click Open export in the plugin list or go to Tools > Export Forminator submissions. On supported Forminator screens, Export this form with attachments and Check this submission’s files open the relevant selection without starting an export.
4. Select submissions and use Check selected files for a quick export or Check for saved export for a larger batch. Review the contents and any warnings.
5. Download the ZIP, or start the saved export and download its ready parts and batch summary. Extract each ZIP separately and open index.html.

Before updating, download ready archives you still need.

= Requirements =

* WordPress 6.5 or later, PHP 8.1 or later, and active Forminator. Tested selected WordPress 6.5.5–7.2 and PHP 8.1–8.6 combinations with Forminator 1.57.1, 1.58.0 and 1.59.1, not every possible combination.
* PHP ZIP support and writable temporary storage outside public web directories. By default the system temporary directory is used. A hosting administrator can configure a suitable private directory with FILEPAFO_PRIVATE_TEMP_DIR in wp-config.php. PHP mbstring is not required.
* Saved, completed, non-spam Forminator submissions. Uploaded files must be local to be included.

== Frequently Asked Questions ==

= Can I find and select specific submissions? =

Yes. Select entries across pages, search by exact submission ID, or filter by visible summary and saved file references. Summary and file-reference filters check at most 500 candidates in the applied period, with a time limit. If asked to narrow the scope, apply a shorter date range. Selecting all in the applied period includes the whole period, not just visible filtered entries. Forminator's own list filters are not carried over.

= What happens if a file is missing? =

Saved upload references are distinguished from verified available files. Missing, unsupported and remote/offloaded files are reported, not fetched. Executable and active-content types, including HTML, SVG and scripts, are excluded with warnings. You must explicitly accept an incomplete export. Its final warnings are included. You can instead correct the source file yourself and check again.

= How can I view my export? =

Extract the ZIP and open index.html in a browser. Each submission has a request.html card and included attachments. Keep the folder structure together so links work. Open register.csv in a spreadsheet or use data.json in your own tools; warnings.json records omissions. No WordPress login is needed to read the exported HTML. There is no native XLSX export.

= How much can I export? =

Quick export: up to 100 submissions, 500 attachments, 100 MiB of attachment bytes and 8 MiB of field data per ZIP.

Saved export: each part is bounded by 1,000 submissions, 500 attachments, 100 MiB of attachment bytes and 1 MiB of field data. Manual saved selections have an expected-count limit of 1,000,000 submissions. All-period tasks have no fixed total count; hosting resources, disk space and task lifetime still limit exports. A submission too large for a saved part can be exported alone if it fits the quick limits.

Extract parts separately. CSV headers can differ between parts; check and align columns before combining them. The final batch summary records actual totals and a part list. For exceptionally large tasks the list may be bounded; use the paginated ready-parts list to retrieve every part.

= Can I close the page during an export? =

For saved exports, yes. WordPress cron advances processing depending on your hosting configuration and site visits. Keeping the page open also advances tasks. If interrupted, check for an existing saved task before starting again. Keep the page open during a quick export and download.

= How long do saved exports last? =

Ready parts allow repeated authorized downloads for 24 hours after completion. Unfinished tasks expire 24 hours after creation. Expiry blocks access; cron or a later cleanup pass removes temporary files. Your host can also clear temporary storage.

Compatible ready 0.4.2 archives retain their original bytes, names and expiry after upgrading; they do not receive new batch metadata. Older unfinished tasks require cancellation and a new selection.

Cancelling an unfinished task or explicitly deleting a ready one affects server temporary exports only, not original data or copies already downloaded.

= Does it support multisite? =

Yes, exports work separately on each site. Saved tasks and downloads are restricted to their original account and site, with current permissions checked. There is no combined cross-site export panel. The batch ID identifies parts, not authorization.

= Is this a backup or migration tool? =

No. It exports copies of selected submissions and available attachments for offline review or handover, not complete Forminator configuration or every internal field. There is no import, restore or transactionally consistent backup. Downloaded archives can contain personal information; share them only with intended recipients.

= Languages =

English is included. Translations use standard WordPress language packs. A separate Russian translation is maintained in the repository. If not available through WordPress, install the PO/MO language pack in wp-content/languages/plugins. Form labels and submitted values are exported as stored, not translated.

= How do I report a problem? =

Use the plugin's Support forum. Include WordPress, PHP, Forminator and File Packs versions, the error and steps with synthetic data, and whether it was a quick or saved export. Do not include real submissions, attachments, credentials, authorization URLs/nonces, server paths or archives containing personal data.

== Screenshots ==

1. Inside a sample ZIP: one folder per submission, with its details and attachments.
2. Browse an offline index of exported submissions.
3. Choose a form, filter the period and select submissions.
4. Check selected files before downloading a ZIP.
5. Large saved exports produce separate ZIP parts and a batch manifest.

== Changelog ==

= 0.4.3 =
* Open exports from a Forminator submissions list or individual entry without auto-starting.
* Preserve selection while searching forms; search submissions and filter saved file references, distinguishing verified available files.
* Recover interrupted saved-task requests without silent duplication or replacement of a ready task.
* Give saved ZIP parts a common batch ID, numbered filenames, per-part data and final batch summary.
* Preserve compatible ready 0.4.2 archives after updating; explicitly restart older unfinished tasks.
* Improve per-site task isolation and multisite uninstall cleanup.
* Support PHP 8.1 in the tested matrix and refresh the separate Russian translation.

[Earlier version history (through 0.4.2)](https://github.com/DanilaH/forminator-file-packs/blob/3a8d8eb324095a30f2ea4c92bdee2ce3438932ae/docs/CHANGELOG_THROUGH_0.4.2.md).
```
