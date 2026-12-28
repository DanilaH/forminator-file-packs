# JSON export contract — schema 1

Every export ZIP includes UTF-8 `data.json` without BOM, alongside CSV, HTML and permitted original attachment bytes. There is no format switch or reverse import. XLSX is deferred.

| Property | Meaning |
|---|---|
| `schema_version` | Integer 1; increment for a breaking contract change. Readers should tolerate new properties. |
| `plugin_version` | Exporter version, independent of the schema version. |
| `generated_at` | UTC ISO 8601 generation time. |
| `timezone` | Site time zone name or UTC offset, applying to submission dates. |
| `form` | Source form `id` and `title`. |
| `status` | Stable `complete` or `incomplete`, based on final warnings for this archive, not a multipart task status. |
| `submission_count`, `attachment_count`, `attachment_bytes` | Actual included totals; attachment bytes exclude HTML/CSV/JSON overhead. |
| `warnings` | Final entry/field/reason warnings, consistent with `warnings.json`. Reasons are localized. |
| `omission_warning_count` | Actual number of final warning records in this ZIP; not a count of missing references when a malformed upload warning may represent multiple references. Added in 0.4.3. |
| `batch` | Present for newly created saved-task parts in 0.4.3; absent for quick exports and old archives. |
| `submissions` | List in numeric entry-ID order. |

Each submission contains `id`, site-local SQL `created_at`, relative HTML `card`, `fields`, `attachments`, and `warnings`.

`fields` is a list of `{key, label, type, value}` for exported non-upload fields. Keys keep Forminator's repeated-field suffixes. Type is the current form field type, or null when unavailable. Values preserve the stored structure and JSON scalar types: strings remain strings (including leading zeroes and formula-like strings), arrays/objects remain structured, booleans/numbers/null are retained. An empty PHP collection exports as `[]`. Text flattening and CSV formula protection continue to apply only to CSV/HTML representations. This is an export of the selected submission data, not a backup of Forminator's internal/addon metadata or form configuration.

`attachments` is a list of `{field, label, name, path, bytes}`. `field` is the saved upload key, `name` the unique ZIP member basename, and `path` a relative path such as `Request-42/upload-1--document.txt`. These refer only to files actually included. Operational source paths/URLs, attachment database IDs, fingerprints and filesystem timestamps are not exported. Empty upload fields produce no attachment; missing/unsupported uploads produce warnings.

JSON is written after source revalidation, so a file omitted after preview has no dangling JSON reference and changes the final status/counts/warnings. Invalid JSON encoding or a checked short metadata write aborts the entire ZIP even with partial consent. Encoding is streamed one field at a time into private temporary storage, with conservative memory/time checks. The exporter never evaluates JSON values; downstream tools should treat them as data.

For non-upload field values, JSON preserves user data rather than escaping it as HTML or altering it for spreadsheet formula protection. HTML cards still escape all text. No absolute operational file references are serialized.

## Saved-task batch metadata (0.4.3 additive schema 1)

`batch` is an object: `id` is an independently generated public 32-character lowercase hex identifier, `created_at` a stable UTC ISO 8601 timestamp, `selection` is `all` or `manual`, `period` is `{from,to}` with site-local YYYY-MM-DD bounds or null for no bound, and `part_number` is a positive 1-based integer. Names follow `file-packs-{id}-part-{number}.zip` (minimum four digits). No private task ID, authorization token, nonce, server path or recipient credentials belong in this object or filename. The batch ID is not a download credential.

`generated_at` is the creation time of the individual archive, unlike stable `batch.created_at`. The existing top-level counts/status/warnings and submission list describe only that part. Each part has the fields present in its own submissions, so register.csv headers may differ; never concatenate by position without checking columns. Keep extracted part folders separate. The final summary is downloaded separately only after the task is ready; older archives are not rewritten to add new metadata or final count information.

### Final saved-task summary JSON

Downloaded separately as `file-packs-{batch.id}-manifest.json` after a new saved task reaches ready and only within its authorized retention period. Schema 1 fields:

- `schema_version: 1`, `batch: {id, created_at, selection, period:{from,to}}` (no part number on the batch summary), `part_count` (actual total ZIP count), and `part_name_pattern` (sequential name convention).
- `totals: {submissions, files, bytes, warnings}` are final included submission/file counts, actual **attachment bytes** before archive compression (not ZIP sizes), and final warning-record count. Warning records are not an exact count of missing references.
- `parts` is an ordered list of `{number, name, size, sha256, submissions, files, warnings}` only when `part_list_complete: true`. `number` starts at 1; `size` is actual finished ZIP size in bytes, `sha256` the digest captured when that archive was finalized. For each part's actual attachment byte count, open the existing `data.json` (`attachment_bytes`), not its compressed `size`. This summary does not contain source data or grant download authorization.
- The optional detailed list is bounded to at most 1,000 parts and a bounded generation time. If the complete sequence cannot be listed within those limits, `part_list_complete: false` and `parts: []`; totals/count/pattern still describe the completed task. Retrieve the actual full list from the authorized paginated ready-parts interface. Do not assume an empty detailed list means zero parts.

Previously ready 0.4.2 archives retain their existing names/bytes, do not acquire a synthetic batch ID or new manifest after an update, and can be downloaded under their existing valid owner/site/expiry checks. Unfinished old-version tasks cannot resume using changed export logic; start a new selection. No re-zipping just to fill in a completed count.
