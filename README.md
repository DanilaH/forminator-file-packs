# File Packs for Forminator

A WordPress plugin that exports selected saved Forminator submissions and local attachments into ZIP packages. Includes readable HTML cards, an HTML index, a CSV register, structured JSON and a warnings manifest. Original records and files remain unchanged.

**Status: 0.4.3 verified, unreleased directory candidate.** The public [WordPress.org release](https://wordpress.org/plugins/file-packs-for-forminator/) remains 0.4.2. The [full functional acceptance evidence](docs/RELEASE_0.4.3_CANDIDATE.md) records all 13 native cases, old-version upgrades, focused mobile reachability and Docker repeat staging on the previously tested archive. The [current directory candidate evidence](docs/RELEASE_0.4.3_DIRECTORY_CANDIDATE.md) records an independently reproduced readme-only installer, byte-identical executable members, modern native integration and official Plugin Check. [Approved presentation assets](docs/publication/assets/README.md) and the [historical changelog](docs/CHANGELOG_THROUGH_0.4.2.md) are retained in the repository. None has been submitted or published.

## Use

1. Install and activate Forminator. Install the public directory release through Plugins → Add New, or install an explicitly approved release ZIP. Before updating, save ready archives you need; unfinished old tasks may require a new selection. A beta using the old `forminator-file-packs` folder must be deactivated and deleted separately. Exported source records/files are not plugin-owned data.
2. Use **Open export** in the plugin list, or open **Tools → Export Forminator submissions** using an account allowed to view Forminator entries.
3. Choose a form, filter dates, select submissions and inspect the preview. Within the applied scope, an exact submission ID can be searched directly. Full-text and attachment-reference filtering checks at most 500 candidate submissions and is time-bounded; narrow the period when asked. Do not interpret a bounded refusal as an empty result.
4. Download the ZIP, or start a saved task and download each ready part and its final batch summary. Missing or unsupported attachments require explicit acceptance of an incomplete package.
5. Extract the ZIP and open `index.html`; each `Request-ID` folder contains its card and attachments. `register.csv` opens in spreadsheet applications; `data.json` preserves exported field values/structure and links to the files inside the ZIP. See [the JSON contract](docs/DATA_FORMAT.md). For multipart tasks, retain matching batch IDs and sequential filenames; keep each extracted ZIP in its own folder. Each part has separate CSV headers based on its fields; align columns before combining.

Minimum WordPress 6.5 and PHP 8.1, verified on the documented native boundary cases (WordPress 6.5.5 and 7.2, PHP 8.1.34–8.6.1 across the listed combinations). PHP ZIP support and writable private temporary storage outside public web directories are required. Quick synchronous exports retain limits of 100 submissions, 500 attachments and 100 MiB. Larger manual selections use saved tasks with an expected-count limit of 1,000,000 submissions; explicit all-period saved tasks have no fixed total submission-count ceiling. Both remain subject to resource, time and retention limits. Each independent part is bounded by 1000 submissions, 500 attachments, 100 MiB of attachment bytes and 1 MiB of field data. A single submission exceeding a large-part boundary must be exported through a smaller quick selection. These are safety limits, not a tested capacity guarantee for every hosting provider. No remote uploads are fetched. HTML, SVG and executable attachments are excluded with warnings.

English UI/package text is included; Russian uses a separate standard WordPress language pack. See [translation installation and review notes](docs/WORDPRESS_REVIEW_2026-10.md). Dates remain visible on narrow screens. Six native repeater upload configurations are tested on Forminator 1.58.0: single, multiple and AJAX multiple uploads, each with and without Media Library storage. The combined 100-entry / 500-file / 100 MiB ceiling has passed a native lab export and a real browser download; host capacity still varies.

## Development

GitHub Actions automatically runs the real WordPress regression matrix on pushes and pull requests. A successful run provides an `installable-plugin` ZIP artifact; failed checks prevent that artifact from being published. See [Actions](https://github.com/DanilaH/forminator-file-packs/actions/workflows/verify.yml) and [CI details](docs/DEVELOPMENT.md#github-actions).

An isolated Docker/VPS staging workflow is available separately; see [staging setup](docs/STAGING.md). The actual VPS has passed two complete test cycles over a private SSH tunnel. Public Caddy routing, DNS and HTTPS have not been configured and are not needed to install the plugin ZIP.

See [setup and tests](docs/DEVELOPMENT.md), [verification report](docs/TEST_REPORT_2026-10-08.md), [integration notes](docs/ADAPTER.md), [roadmap](ROADMAP.md), [v1 specification](docs/V1_SPEC.md) and [remaining acceptance work](docs/ACCEPTANCE.md).

Build the installable ZIP with `python3 scripts/build.py`. The output is `dist/file-packs-for-forminator-0.4.3-dev.zip`; development tests and fixtures are excluded.

## Boundaries

Forminator only; saved active nonspam submissions; verified local attachments. No migration, source-file renaming, cloud integrations, CRM, SaaS, scheduled exports or license server. No telemetry. Future Pro work stays separate and depends on validated demand.

This independent Forminator add-on is published on WordPress.org at version 0.4.2. The 0.4.3 candidate has not been submitted or published. No certification, guaranteed hosting capacity or paid feature is claimed.

## License

GPL-2.0-or-later. Independent project; not affiliated with WPMU DEV.

The 0.3.2 interface adds a quick start, a review of selections across pages, visible operation notifications and direct retries. Editing dates pauses export but preserves selection until the new period loads successfully. [UX audit](docs/UI_UX_AUDIT_2026-10-11.md); current-commit CI/Docker/VPS checks are required before distribution.

The 0.3.3 refinement checks PHP ZIP and an actual bounded private-storage write before preview, provides descriptive dated ZIP filenames and site-calendar quick periods (last seven days/current month). Session expiry offers a page refresh. Browser requests have 90-second JSON / 10-minute ZIP waiting limits and a stop-waiting action; stopping browser waiting does not guarantee server cancellation. Source authorization, package resource guards and private cleanup remain enforced.


The 0.3.4 usability pass adds bounded descriptions and attachment counts to the offline index, visible selection capacity, actionable omission guidance, a persistent download-result panel, optional local quick-start collapse memory, automatic choice of an only available form and a browser leave-page warning while downloading. No submission data is stored in browser storage; browser leave warnings are best effort. First-time human usability testing remains outstanding.

The 0.3.5 interface centers on selecting submissions and checking/downloading a ZIP. Help and custom dates are collapsed by default; successful readiness is hidden. A compact confirmation reports verified contents and explicitly asks consent for omissions. List attachment counts are saved references, not a claim of file availability. No new endpoint or source mutation is introduced.


Large exports save progress in private local storage and run short WP-Cron steps. An open export page also advances them when cron/loopback is blocked. Closing the page does not guarantee immediate background progress on low-traffic sites. Results remain privately downloadable for 24 hours after completion; cancellation and expiry address only exporter-owned files. Expiry blocks access, with physical cleanup dependent on scheduled or subsequent cleanup passes. Downloaded copies remain on the recipient device. Disk, execution time and memory remain real hosting constraints. See [large-export architecture and checks](docs/LARGE_EXPORTS.md).


The 0.4.0 implementation has a dedicated [verification record](docs/LARGE_EXPORT_VERIFICATION_2026-10-14.md). Release/deployment gates still require successful native, Docker and actual VPS runs for the current main commit.

## 0.4.3 saved-task batch handoff

New saved tasks use an independently generated public batch identifier, a stable UTC creation time, site-date period and 1-based sequential file names. This identifier groups downloads only; it is not the private task identifier, nonce or permission token. Each part's extracted index and JSON describe the actual part, not the complete task. A final JSON summary available only when the task is ready describes actual aggregate totals and ordered parts; `totals.bytes` means included attachment bytes, whereas each listed part's `size` is its ZIP file size. A detailed part list can be omitted if it exceeds the bounded count/time limit (`part_list_complete: false`); the total part count remains exact and the ready-parts list stays paginated. Neither a single archive nor a final summary merges the CSV registers. Keep extracted parts in separate folders and align CSV headers before combining data.

Saved tasks are site- and owner-scoped, including on multisite. Cancel unfinished tasks when necessary. Save ready parts and explicitly delete the ready task (or wait for expiry and cleanup) before starting another saved task. Ready 0.4.2 archives keep their original bytes, names and expiry across upgrade; unfinished older tasks require a new selection. Removal/expiry affects temporary files created by this plugin, not source Forminator entries/attachments or downloaded copies. On hosts where private directories are inaccessible or wiped, re-create a selection rather than sharing server storage details. Do not provide real submissions, attachments, credentials, access URLs/nonces or raw private logs when reporting problems. Supply versions, visible error and reproducible synthetic steps.
