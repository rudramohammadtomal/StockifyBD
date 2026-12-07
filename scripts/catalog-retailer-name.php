<?php
// Literal retailer substitution in previously authorised product copy, including the name in domains.
function stockifybd_catalog_retailer_name(string $copy): string {
    return preg_replace('/accessories\s*vandar/i', 'StockifyBD', $copy);
}
