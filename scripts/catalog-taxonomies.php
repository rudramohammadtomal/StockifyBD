<?php
// Used only by the guarded, local WP-CLI catalog finalizer.
defined('WP_CLI') && WP_CLI || exit;

function stockifybd_catalog_taxonomies(string $csv): array {
    $handle = fopen($csv, 'rb');
    $columns = array_flip(fgetcsv($handle, 0, ',', '"', ''));
    $terms = [];
    while ($record = fgetcsv($handle, 0, ',', '"', '')) {
        $terms[$record[$columns['Meta: _stockifybd_catalog_id']]] = [
            $record[$columns['Categories']], $record[$columns['Brands']],
        ];
    }
    fclose($handle);
    return $terms;
}

function stockifybd_catalog_term_ids(string $text, string $taxonomy): array {
    static $paths = [];
    $ids = [];
    foreach (explode(',', str_replace('\\,', "\0", $text)) as $path) {
        $parent = 0;
        foreach (explode('>', $path) as $level) {
            $name = trim(str_replace("\0", ',', $level));
            if ($name === '') continue;
            $key = $taxonomy . ':' . $parent . ':' . $name;
            if (!isset($paths[$key])) {
                $term = term_exists($name, $taxonomy, $parent);
                if (!$term) $term = wp_insert_term($name, $taxonomy, ['parent'=>$parent]);
                if (is_wp_error($term)) throw new RuntimeException('Could not map catalog term: ' . $term->get_error_code());
                $paths[$key] = (int)$term['term_id'];
            }
            $parent = $paths[$key];
        }
        if ($parent) $ids[] = $parent;
    }
    return array_values(array_unique($ids));
}
