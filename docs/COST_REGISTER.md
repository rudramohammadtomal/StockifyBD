# Cost and license register — zero mandatory subscription policy

Owner requirement: no required recurring software fees or metered paid service beyond existing hosting. Prefer project-owned code and free/open-source components. If a paid software component is unavoidable, request explicit approval and prefer a verified one-time perpetual license; do not promise lifetime updates. No purchase or activation authorized by this document. Costs can change; verify actual license and terms when selecting versions.

| Component | Proposed choice | Cost status / limitations | Approval |
| --- | --- | --- | --- |
| Hosting | Existing PHP/MySQL-capable host/VPS | Existing recurring hosting accepted; exact plan not inspected | Hosting only |
| WordPress + WooCommerce core | Open source/free core | No required core license fee; hosting and maintenance still needed | Direction approved |
| Theme / core / courier / marketing modules | Original project-owned code | No mandatory plugin subscription; development/maintenance work required | Direction approved |
| SEO | WP/Woo + custom or verified free plugin | No paid plan required; evaluate actual features | Pending selection |
| Action Scheduler | Woo bundled capability | No separate paid queue required | Proposed |
| Image processing | GD/Imagick on host | Included if installed; server resource use | Verify host |
| Cache/CDN | Host local cache; optional free CDN | Free tier may change; no critical dependency | Optional only |
| Object storage | Local media initially | No required R2/S3 or paid quota; storage expansion costs possible | Local default |
| Git / CI | Existing private repo, local tests or free quota | No mandatory paid collaboration/CI service | Verify access |
| Mail | Included host mail if adequate | Deliverability/quotas may limit; no paid SMTP required at launch | Verify |
| SMS/OTP | Not required | Paid delivery would require approval | Disabled |
| Steadfast | Merchant API | Confirm API/account terms; shipment/return/COD charges separate | Contract pending |
| Meta Pixel/CAPI | Custom direct integration | No paid CAPI gateway required; ad spend separate, terms apply | Live off |
| GA4/Search Console | Optional free capabilities | Terms/quotas may change; opt-in | Live off |
| Payment gateway | Deferred | Future provider/transaction fees need approval | Disabled |
| Backup | Included host + existing owner-controlled off-server disk/NAS if available | Additional storage may cost; test restore | Verify |
| Domain/SSL | Existing domain; free supported TLS if available | Domain renewal may be separate; not eliminated by coding | Verify |

## New dependency or purchase request

- Date / ticket / requester:
- Component and exact version, official source/license:
- Why required; alternative project-owned/free solution:
- One-time price, recurring fee, usage cap/overage, renewal/updates, currency/tax:
- What happens when free tier ends or license expires:
- Security/maintenance and data-sharing implications:
- Owner decision (approved/rejected/deferred), date and evidence:

Block mandatory paid service until approved. Distinguish operational delivery, domain, ad and payment costs from software fees. Do not write "free forever" without an enforceable verified commitment. Record rejected dependencies as well as accepted ones.

WC-001 local stack uses existing free WordPress/Woo core (GPL), WordPress SQLite Database Integration 3.1.3 (GPL), PHP 8.3.37 (PHP License), SQLite (public domain), WP-CLI 2.12.0 (MIT) and Git. No purchases, license activation, hosted service or mandatory subscription. Demo photos are local fixtures; commercial redistribution rights have not been verified.

WC-002 reuses the same five offline tool/package inputs recorded in WC-001. No new paid service or build-time API. The second independent fixture consumes local disk only.

WC-003: project plugin GPL-2.0-or-later, native Woo COD and classic shortcodes. Portable MariaDB Community Server 11.4.9 (GPLv2, local test use). GitHub private repository under the owner's authorized account; no paid service or add-on activated. No online payment provider or transaction fee dependency.

WC-005 uses installed WordPress, WooCommerce, local PHP and browser-native suggestions. No search SaaS, translation API, subscription, new package or paid quota.

WC-006: owner-specified customer delivery charges of ৳70/৳130, configurable using free WooCommerce core. Actual merchant courier fees remain separate and unverified. No new software cost.

WC-007 uses native Woo product inventory, order metadata and database locking. Python standard library, the existing browser and local MariaDB serve development tests. No added software purchase, subscription or external stock service.

WC-008 uses the existing WordPress, WooCommerce and local MariaDB/SQLite runtimes. Product photos use local storage and the bundled Pillow decoder. Source files are deduplicated and converted to one bounded WebP per distinct image. No additional software purchase or subscription. Source bandwidth and disk usage depend on the actual catalog.

WC-029 uses the existing original theme, commerce plugin, WordPress Dashicons, native browser controls and WooCommerce catalog data. Added software and recurring cost are zero.

WC-009 uses the existing WooCommerce Action Scheduler, WordPress CLI, MariaDB and project-owned PHP code. Added license, subscription and test booking cost is zero. The public Laravel SDK was consulted as documentation. Actual merchant parcel, return and COD fees await merchant confirmation.

WC-010 uses the project plugins, WooCommerce Action Scheduler and local fixture tools. Added software, subscription and parcel charges are zero. The carrier ledger is a mock database table.

WC-011 uses project-owned PHP, CSS and JavaScript, WooCommerce core and the existing MariaDB instance. Added software, subscription and mock shipment cost are zero. Guest access uses one expiring credential row per participating order. Viewing a parcel creates no attachments or per-view files.

WC-012 uses the bundled Action Scheduler, existing MariaDB and project-owned PHP. No added service, subscription or parcel fee. Each parcel retains up to 500 event rows and displays up to 50. Poll batches are bounded and create no filesystem artifacts per event.

WC-015 uses the existing WooCommerce/WordPress runtime, bundled optional PHP OPcache and project-owned assets. Four small self-contained HTML error files cover server failures. No image derivatives were generated and no service fee or subscription was introduced. The upstream nginx Windows build (two-clause BSD license) was used only in an isolated local test and is excluded from Git and the storefront.

WC-030 uses project-owned theme styles, the system font and WooCommerce's bundled gallery and checkout. The changes add no runtime package, paid service, external asset request or subscription.

WC-014 uses the existing WooCommerce HPOS store, MariaDB and project-owned courier plugin. Two local InnoDB tables hold revisions and payout line identities. One booking row also stores its item manifest. No service fee, subscription, new runtime dependency or file per financial transaction.

WC-031 uses the existing WordPress HTML sanitization and parser. No new paid service, frontend library, media file or catalog migration.

WC-016 adds project-owned PHP and a post template to the existing WordPress/WooCommerce installation. No additional package, service, paid account, AI API, tracking pixel or per-product file is required. Native metadata, small database options and existing Media Library images supply the feature.

WC-017 uses WordPress/WooCommerce hooks, WP-CLI and the catalog importer’s existing Pillow dependency. No optimizer service, storage subscription, worker schedule or per-request disk cache. Hosting quota, filesystem headroom and any cost of future capacity remain unverified.

WC-018 uses WooCommerce, WordPress and the local PHP image extension. No new subscription, third-party storage, queue or mandatory plugin. Evidence increases database and backup size, with one bounded photo per case.

WC-019 uses PHP, WordPress, WooCommerce and two indexed InnoDB tables. No paid library, analytics provider, remote request or subscription. Hosting storage, backups and periodic expiry cleanup use the existing host.

WC-020 adds no paid service, SDK or per-event file. Optional consented page events use the existing queue and expiry cleanup. Hosting write volume and cleanup capacity require measurement before any public rollout.

WC-021 uses PHP XMLWriter, the existing Woo catalog and local disk. One current output and a small lock file persist. Allow space for a second feed during replacement. No catalog hosting, upload API or subscription is required.

WC-033 uses the existing WordPress database, WooCommerce cards and local theme. Staff can update priority SKUs and categories in the homepage editor. The public Bangladesh marketplace search list was checked manually. Recurring service cost added: BDT 0.

WC-023 · The local encrypted rehearsal uses OpenSSL included in Git for Windows. No additional service, subscription or hosting cost. Actual off-host storage and key custody depend on the future host and owner-approved destination.

WC-021 · The optional private HTML report uses the existing local feed scan and one replaceable file outside WordPress. The campaign dashboard reads the existing consent and order-event tables. Neither feature adds a service, subscription or scheduled export.
