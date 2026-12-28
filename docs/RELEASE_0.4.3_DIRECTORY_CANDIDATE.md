# File Packs 0.4.3 — exact directory candidate verification

**Status: verified, unreleased.** The selected design A and five gallery images are stored under [publication assets](publication/assets/README.md). The [approved directory text](DIRECTORY_COPY_0.4.3_DRAFT.md) now appears in the actual `plugin/readme.txt`. No main, SVN, WordPress.org listing, tag, asset or release was published. The public directory remains 0.4.2 pending explicit owner publication approval.

## Exact package identity and scope

- Fully tested runtime archive before presentation-only revision: source `ff30a7ba88c88c01ea6ff6ca9656cd4e98332248`, 60,243 bytes, SHA256 `9263488511225754c6642068e0186524781914a4cb00c98ada4c20b0f1f31d84`. Its full 13 native integrations (11 single-site, 2 multisite), 9 eligible real 0.4.2 upgrades, focused mobile, separate actual unattended Docker, and package evidence are retained in [full original acceptance](RELEASE_0.4.3_CANDIDATE.md).
- New directory candidate: source `39c710ac2f25091599674841131ba34d8c616aab`, 58,374 bytes, SHA256 `e983c50b086fe99911a4f080fa1cb06be9cf73d65b58635c73a374ed26eb9f4e`.
- Candidate's **only installer member change** is `file-packs-for-forminator/readme.txt` (Git blob `c106f33242235e6da73631887e37790c85739bee`). 9,693 UTF-8 bytes, 138-character short description, no version/requirements change. Historical changelog preserved in [the archival guide](CHANGELOG_THROUGH_0.4.2.md). All other 10 installer members, RU translation source and compiler, builder and package checker are byte/Git-blob identical to the fully tested archive.
- Separate Russian language ZIP remains 28,129 bytes, SHA256 `0fcc97c1bc2e9087a6cc7198cf03868f988a4bcc440e230a5ba16539c5988e99`. Exactly two members, CRC clean; no translations bundled in plugin ZIP.
- Independent actual builder double output matched byte-for-byte, all 11 installable entries CRC clean. Independently fetched 24 exact candidate Git blobs (installer members, builder/compiler and 11 selected gallery/brand assets). Source comparison and archive member byte comparison confirmed the single readme-only change. Assets/evidence are outside the installer whitelist.

## Current-byte representative native verification

[Run 52353334623](https://github.com/DanilaH/forminator-file-packs/actions/runs/52353334623), isolated wrapper `0eb402c7`, parent exact candidate `39c710ac` — only two workflow files differ in wrapper to select and pin the representative test. Both jobs succeeded:

- [Native job 161926353831](https://github.com/DanilaH/forminator-file-packs/actions/runs/52353334623/job/161926353831): exact WP **7.2**, PHP **8.6.1**, Forminator **1.59.1**. Actual installed native full single-site integration, immutable old official 0.4.2 upgrade, browser/UI, preserved source snapshots (forms, entries, meta and files), independent ZIP/HTML/CSV/JSON output validation, security 32 checks and upgrade 48 checks. Actual official Plugin Check **2.1.0** yielded `[]`, zero diagnostics, not only zero errors.
- [Package job 161928618686](https://github.com/DanilaH/forminator-file-packs/actions/runs/52353334623/job/161928618686): actual second clean builder and strict check-package, CRC/source bytes/readme metadata and literal current installer and unchanged RU hash pins. Uploaded the exact candidate artifacts below.

This new archive passed a **representative current-byte integration and official Plugin Check**, not a repeat of every earlier matrix cell or Docker. The earlier full matrix and multisite/native environment claims concern the identical executable bytes in the historical installer; they are separately documented. There is no blanket platform, hosting, accessibility, security or restore certification. The full and Docker workflows on this branch retain their full test suites and now pin the new current archive; only expected SHA literals changed, no full rerun was triggered for documentation-only changes.

## Independent downloaded artifact verification

All three downloaded GitHub outer SHA256 values matched server metadata and CRC checks. Inner installable and RU ZIPs independently matched the exact current hashes, sizes, and entries; the verification archive contains actual native evidence and does not embed the installer.

| Artifact | Outer ZIP bytes / SHA256 / CRC entry count | Inner or evidence |
|---|---|---|
| [18073124225](https://github.com/DanilaH/forminator-file-packs/actions/runs/52353334623/artifacts/18073124225) installer | 57,512 / `a27f6bca6b81d216ae729165c75a7782e578e3deab8a8fb62bbabb47ad29822e` / 1 | 58,374 bytes, exact `e983c50b086fe99911a4f080fa1cb06be9cf73d65b58635c73a374ed26eb9f4e`, CRC 11 |
| [18074058343](https://github.com/DanilaH/forminator-file-packs/actions/runs/52353334623/artifacts/18074058343) RU | 28,234 / `be8b3d9de38e96339573da0f28e80d9b1403a9e462f9e0045bbd5782df5c93f3` / 1 | 28,129 bytes, exact `0fcc97c1bc2e9087a6cc7198cf03868f988a4bcc440e230a5ba16539c5988e99`, CRC 2 |
| [18073898869](https://github.com/DanilaH/forminator-file-packs/actions/runs/52353334623/artifacts/18073898869) native evidence | 2,235,552 / `e495b5e7ef0f22884deeb759424903a0d8e20c2884b94e276488ec2e7e0c4df1` / 58 | `plugin-check.json` exactly `[]`; actual environment and results JSON checked |

## Presentation boundary

All gallery source data is synthetic. The first composed panel uses a literal actual extracted archive tree and a real offline submission card; the other four are actual native captures. The source SVG and exact 128/256 icons, 772x250/1544x500 banners, ordered gallery, captions, dimensions, hashes and provenance are in [assets](publication/assets/README.md). They are not installer files. WordPress.org directory assets are shared across versions: do not publish selected assets ahead of the matching release. Release approval and public submission are separate decisions.
