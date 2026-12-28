# File Packs 0.4.3 — exact candidate verification

Status: **unreleased; native acceptance pending**. This branch does not publish to WordPress.org or alter main.

- Source freeze: `0850ef3e05b5f4cf2d7ac6507204772843988ff6` (based on reviewed 0.4.2 source `24f78fbb0379547d972fa1d61a196b88abe2b95a`).
- Proposed installer: `file-packs-for-forminator-0.4.3-dev.zip`, 59,873 bytes, SHA-256 `9aa1de2862a18c37c699890033ee4a26381d3be8ca261aace74fd9fd5740f441`, exactly eleven entries. Independent local clean builds matched byte-for-byte, package checker, archive CRC and JavaScript syntax passed. PHP lint and native acceptance are separate CI gates.
- Prior official WordPress.org 0.4.2 installer SHA-256: `1f5b6a6d8e1a4785f779ad34e4cbae34e2d1f305837c48a010a23211d62bdbd9`. Upgrade acceptance must use this actual archive, compare executable members to reviewed source, and prove immutable ready ZIP bytes and original TTL, site, current permissions and owner. Incomplete legacy tasks must not resume.
- QA tree: `0fba024a68664ef63a7b8e2f44186719981c2a90`. Exact package hash is pinned throughout CI. Actual native acceptance uses isolated WordPress/Forminator installations with synthetic submissions only, no live site access.

Required: eleven WordPress/PHP/Forminator native combinations (nine historical, two full PHP 8.1 boundaries), plus two real multisite lifecycle cases with page size one. The 8.1 candidate minimum is provisional until both actual boundary jobs pass. The official old version declares PHP 8.2, therefore the real old-to-new upgrade is performed at supported historical runtimes, not by bypassing the old minimum.

No generic hosting guarantee, external file fetch, cross-site export UI, Pro implementation, marketplace submission or automatic publication. Record actual failures and fixes separately; historical tests cannot certify new installer bytes.

## Native regression round 2

First full run [52335268118](https://github.com/DanilaH/forminator-file-packs/actions/runs/52335268118) reached the same real Russian UI regression in all eleven single-site cases after preceding lifecycle/HTTP gates: the changed empty-selection help was missing from the historical separate RU catalogue. Initial multisite fixtures used invalid hyphenated native usernames before exporter tasks. Current localization source is `8aacc64b8888f9f3a411271745ca82474071a316`: all new Russian strings are included in the standard separate catalogue, no language files bundled into the installer. Independent double build confirms the same installer SHA and deterministic RU package 28,129 bytes SHA-256 `0fcc97c1bc2e9087a6cc7198cf03868f988a4bcc440e230a5ba16539c5988e99`, exact current PO/MO members. The complete matrix is rerun with both digests pinned. No historical green result is a substitute for current acceptance.
