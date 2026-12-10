# WC-035 · Exact-model review and final brand decisions

10 December 2026. The private branch was pushed and its first checkpoint independently matched `2d1138c`. This follow-up covers the 36 deferred brands and three primary photos. Changes apply to the local catalog.

## Confirmed brand assignments

| Export ID | Brand | Model | Evidence |
| --- | --- | --- | --- |
| 30058 | MT | Xtreme 16K Android TV Box | The MT logo and Xtreme 16K mark are visible together on the unit. Pickaboo names MT as the brand of the same model. [Source](https://www.pickaboo.com/product-detail/mt-xtreme-16k-ultra-hd-android-tv-box) |
| 63432 | iDock | E05 folding stand | The maker lists E05. Its product photograph matches the cross-frame, central magnetic disk, support feet and stepped adjustment on the imported photo. [Source](https://www.idock.com.cn/products/idock-portable-folding-ergonomic-height-adjustable-multi-functional-laptop-stand-3-in-1-magnetic-aluminum-alloy-laptop-holder-1) |
| 80642 | Ikarao | Break X2 travel bag | The official accessory FAQ describes the 10 mm padding and folding hand truck. Star Tech names Ikarao for the exact Break X2 bag; the source description matches both details. [Source](https://www.ikarao.com/apps/frequently-asked-questions?faq-article-id=501124&faq-section-id=110585) |
| 87720 | One Plus | OP-13 beard trimmer | The imported photographs show the spaced grooming mark and OP-13. Diamu lists that exact grooming model. The electronics brand has its own existing slug. [Source](https://diamu.com.bd/product/oneplus-op-13-beard-trimmer/) |
| 90193 | KEYi Tech | Loona Petbot Premium | The original lists the Premium four-wheel pet robot; KEYi sells that named model with a charging dock. [Source](https://keyirobot.com/products/petbot) |
| 90680 | KUMI | K3 smartwatch | KUMI lists K3 in its own catalog. The import explicitly names both the brand and model and shows the round mesh-band watch. [Source](https://www.kumi.top/product/754.html) |

The OP-13 uses the dedicated `one-plus-grooming` slug. The existing OnePlus electronics archive is separate. Local distributors have used both Xtreme and Ikarao in the bag title. The matching accessory specifications and the explicit brand on the [Break X2 bag listing](https://www.startech.com.bd/xtreme-ikarao-waterproof-travel-bag-for-break-x2-speaker) support Ikarao.

## Verified primary photos

| Export ID | Product | Evidence and local action |
| --- | --- | --- |
| 21974 | QCY PB20A | The previously imported item 69355 explicitly identifies PB20A in the description and lists 20,000 mAh, 45 W and a built-in USB-C cable. Verified the model and photo design against QCY. Reused its existing WordPress attachment. [QCY](https://www.qcy.com/products/qcy-45w-charger-pb20a) |
| 43161 | JBL Live Buds 3 | The original export's description links to an image directly on the source store. Its WordPress media API also attaches that image to 43161. The reviewed graphic shows the stemless buds and touchscreen case. [Source listing](https://accessoriesvandar.com/product/jbl-live-buds-3-true-earbuds/) · [JBL](https://www.jbl.com/LIVEBUDS3.html) |
| 50648 | Xiaomi Wireless Mouse Lite 2 | The original description identifies XMWXSB02YM and both black and white. The supplier store's own media search returned a black product photo named with this exact model code. Selected the black top view as the representative image. [Xiaomi specifications](https://www.mi.com/global/product/xiaomi-wireless-mouse-lite-2/specs/) |

Only two new WebP files and attachments are needed. Derivative sizes and extra gallery entries were omitted. The [photo manifest](../../scripts/local-catalog-photo-corrections.json) pins the source and SHA-256; the checkout contains no downloaded media. Source-store links support the local import. Commercial image reuse rights are a separate launch check already recorded in the [search guide](../SEARCH_DISCOVERY.md).

## Owner-confirmed unbranded items

On 10 December 2026 the owner confirmed these 30 locally sourced products have no brand. The WooCommerce brand field was already empty for each one, so this decision required no product edit. The [decision register](WC-035-manual-brand-check.csv) records each original export ID and its closed outcome. The notes below reproduce the questions considered before the owner answered.

| Export ID | Product | Initial review notes |
| --- | --- | --- |
| 10013 | Foldable desktop phone stand with built-in power bank | No maker or model on the stand. |
| 10555 | Travel bundle: Baseus 20,000 mAh power bank, RECCI RSK-W30 speaker and coffee cup | Several brands. Confirm whether the bundle has its own brand. |
| 27514 | 3-in-1 15 W wireless charging pad, alarm clock and night light | The listing leaves its brand unspecified. |
| 32659 | Rechargeable calculator with writing tablet | No maker or model. Separate listing from 78352. |
| 34801 | Iron Man Arc Reactor 15 W wireless charger | The character design identifies the theme. Check the maker on the box. |
| 39507 | 140 W auto power-off charging adapter | One image filename mentions Anker. The adapter has no matching brand or model marking. |
| 43802 | XG88 Pro Bluetooth smart glasses | Different sellers use XG88 Pro. Check the brand and regulatory label on the actual frame or box. |
| 46000 | NJWJ008 rechargeable automatic pencil sharpener | The model matches. Supplier brand labels disagree. |
| 48476 | Iron Man Arc Reactor wireless charger with lifting mechanism | Separate listing from 34801. Check the manufacturer and item code. |
| 53331 | P8 USB rechargeable clip fan | The P8 marking alone does not identify a maker. |
| 60942 | Rechargeable handheld milk frother | No maker or model on the listing. |
| 76697 | X01 auto-eject USB-C charging separator | An X01 manual exists, but the pictured unit has no identifying maker's mark. |
| 78269 | Rechargeable motion-sensor indoor lamp | Multiple suppliers sell this wooden-stick design. |
| 78346 | USB-C rechargeable AA / AAA batteries, four-pack | Photo shows USB Rechargeable. Check the cell wrapper or package for a brand. |
| 78352 | Rechargeable calculator with 6.5-inch LCD notepad and pen | No maker or model. Separate listing from 32659. |
| 78947 | K412 folding bottle opener and knife keyring | K412 identifies the item design. Supplier or package brand needed. |
| 84068 | Transparent rechargeable lighter with flashlight | The source category alone does not establish the maker. |
| 84885 | K6 rechargeable 4 L humidifier | K6 and tank size match, but no source establishes the brand on this unit. |
| 90818 | HK9 Ultra 2 AMOLED smartwatch with ChatGPT | WearFit Pro identifies the companion app. Check this generation's package. |
| 90860 | Hanging neck massager with heat and TENS/EMS | Generic description and unmarked photo. |
| 91690 | Compressed face towels / travel coin tissues | Package identification and supplier item code needed. |
| 91741 | HK9 Ultra AMOLED smartwatch with ChatGPT | Earlier model than 90818. Verify this unit separately. |
| 93019 | USB rechargeable touchless foam/gel soap dispenser | Capacity and sensor specifications are shared by multiple models. |
| 93028 | Natural wood MagSafe desktop charging stand | MagSafe describes compatibility. Check the stand maker. |
| 93063 | Magnetic ball perpetual wall calendar | No maker's mark visible on the calendar. |
| 93069 | Windproof USB-C double-arc lighter with LED lighting | Several suppliers use this housing. Need package or invoice. |
| 96120 | Blue silicone smartwatch strap, 20 / 22 mm | Colour and lug width only. Check strap packaging. |
| 96125 | Wine-purple silicone smartwatch strap, 20 / 22 mm | Colour and lug width only. Check strap packaging. |
| 96130 | Pink silicone smartwatch strap, 20 mm | Colour and lug width only. Check strap packaging. |
| 97721 | ID115 Plus smart sports bracelet | Multiple brands use the ID115 family name. Check the exact variant and box. |

The check included source titles, descriptions, available product photos and the source-store brand fields for all 36. Illustrative unresolved comparisons include the [XG88 Pro filing](https://fccid.io/2BBNW-XG88PRO), an [X01 manual](https://manuals.plus/m/1031213e68b1383ebae54f6e1725f666d41b1fce4c870541a0a17c095cb37834), the [NJWJ008 seller listing](https://extremegadgets.com.bd/all-products/njwj008-rechargeable-automatic-electric-pencil-sharpener/) and the [P8 clip fan listing](https://www.daraz.com.bd/products/p8-usb-i468426813.html). A matching model sold under multiple names needs a mark on the actual unit or supplier documentation.

## Reproduce

From `C:\StockifyBD`, start with the documented local export import and take a SQLite online backup. On this computer the follow-up snapshot is `.local/wc035-followup/before-followup.sqlite`. The photo preparation uses the original importer and the existing Pillow runtime when downloading. Local restores that already contain the checked WebP files can skip downloading.

```powershell
python scripts/prepare-local-reviewed-photos.py --download
$php = '.\.local\php\php.exe'
$cli = '.local/wp-cli.phar'
& $php $cli --path=wordpress eval-file scripts/correct-local-catalog.php check
& $php $cli --path=wordpress eval-file scripts/correct-local-catalog.php apply
& $php $cli --path=wordpress eval-file scripts/correct-local-catalog.php check
& $php $cli --path=wordpress eval-file tests/local-reviewed-catalog.php
python -X utf8 tests/verify-local-catalog.py
```

The original CSV preserves the first review. The six entries in [local-confirmed-brands.json](../../scripts/local-confirmed-brands.json) take precedence on a fresh replay and advance only the expected prior unconfirmed state on an existing install. The original full-ticket rollback restores the pre-WC-035 assignments. WordPress retains reusable attachments and term records. To undo only this follow-up in an offline copy, use the pre-follow-up snapshot. Keep later orders and editor changes when planning a live migration.

[Original WC-035 handover](20261210-WC-035-catalog-discovery.md) · [Test log](../TEST_LOG.md#test-wc035-002--exact-model-follow-up)
