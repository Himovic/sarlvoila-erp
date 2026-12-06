<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Personnalisations SARL VOILA - module Inventaire (suite)
 *  - Mouvements internes avec le département production :
 *      * Exportation  : sortie de l'inventaire vers la production (stocké dans goods_delivery, production_flow = 1)
 *      * Réception    : entrée de la production vers l'inventaire (stocké dans goods_receipt, production_flow = 1)
 *    chacun avec sa propre numérotation et le workflow Brouillon -> Confirmé -> Validé (le stock bouge à la validation)
 *  - Dépôt unique (Dépot 1) proposé par défaut partout
 *  - Contrôle des opérations non validées portant sur les mêmes articles
 */

define('WH_PROD_EXPORT', 'export');
define('WH_PROD_RECEPTION', 'reception');

/**
 * Colonnes / options nécessaires (appelé par wh_voila_ensure_schema)
 */
function wh_voila_production_schema()
{
    $CI = &get_instance();

    foreach (['goods_delivery', 'goods_receipt'] as $table) {
        if (!$CI->db->field_exists('production_flow', db_prefix() . $table)) {
            $CI->db->query('ALTER TABLE `' . db_prefix() . $table . '` ADD COLUMN `production_flow` TINYINT(1) NOT NULL DEFAULT 0;');
        }
    }

    // workflow Brouillon -> Confirmé -> Validé pour les réceptions de production
    $receipt_columns = [
        'wf_confirmed'    => 'TINYINT(1) NOT NULL DEFAULT 0',
        'wf_confirmed_by' => 'INT(11) NULL',
        'wf_confirmed_at' => 'DATETIME NULL',
        'wf_validated_by' => 'INT(11) NULL',
        'wf_validated_at' => 'DATETIME NULL',
    ];
    foreach ($receipt_columns as $column => $definition) {
        if (!$CI->db->field_exists($column, db_prefix() . 'goods_receipt')) {
            $CI->db->query('ALTER TABLE `' . db_prefix() . 'goods_receipt` ADD COLUMN `' . $column . '` ' . $definition . ';');
        }
    }

    // numérotation propre à chaque type de mouvement de production
    add_option('wh_prod_export_prefix', 'EXP-PROD-', 1);
    add_option('wh_prod_export_next_number', 1, 1);
    add_option('wh_prod_export_year', date('Y'), 1);
    add_option('wh_prod_reception_prefix', 'REC-PROD-', 1);
    add_option('wh_prod_reception_next_number', 1, 1);
    add_option('wh_prod_reception_year', date('Y'), 1);
    add_option('wh_prod_department_name', 'Département production', 1);

    // dépôt unique
    add_option('wh_default_warehouse_id', 1, 1);

    // alerte des opérations non validées
    add_option('wh_pending_operations_warning', 1, 1);
}

/* ---------------------------------------------------------------------------
 * Dépôt par défaut (Dépot 1)
 * ------------------------------------------------------------------------- */

/**
 * Identifiant du dépôt unique / par défaut
 */
function wh_default_warehouse_id()
{
    static $id = null;
    if ($id !== null) {
        return $id;
    }

    $CI = &get_instance();
    $id = (int) get_option('wh_default_warehouse_id');
    if ($id > 0) {
        $CI->db->where('warehouse_id', $id);
        if ($CI->db->count_all_results(db_prefix() . 'warehouse') > 0) {
            return $id;
        }
    }

    $CI->db->select('warehouse_id');
    $CI->db->where('display', 1);
    $CI->db->order_by('order', 'asc');
    $row = $CI->db->get(db_prefix() . 'warehouse')->row();
    $id  = $row ? (int) $row->warehouse_id : 0;

    return $id;
}

function wh_default_warehouse_name()
{
    $CI = &get_instance();
    $CI->db->where('warehouse_id', wh_default_warehouse_id());
    $row = $CI->db->get(db_prefix() . 'warehouse')->row();

    return $row ? $row->warehouse_name : '';
}

/* ---------------------------------------------------------------------------
 * Numérotation des mouvements de production
 * ------------------------------------------------------------------------- */

function wh_prod_type_config($type)
{
    if ($type == WH_PROD_RECEPTION) {
        return [
            'table'       => db_prefix() . 'goods_receipt',
            'detail'      => db_prefix() . 'goods_receipt_detail',
            'fk'          => 'goods_receipt_id',
            'code_column' => 'goods_receipt_code',
            'option'      => 'wh_prod_reception',
            'rel_type'    => 1,
        ];
    }

    return [
        'table'       => db_prefix() . 'goods_delivery',
        'detail'      => db_prefix() . 'goods_delivery_detail',
        'fk'          => 'goods_delivery_id',
        'code_column' => 'goods_delivery_code',
        'option'      => 'wh_prod_export',
        'rel_type'    => 2,
    ];
}

function wh_prod_normalize_type($type)
{
    return $type == WH_PROD_RECEPTION ? WH_PROD_RECEPTION : WH_PROD_EXPORT;
}

/**
 * Aperçu du prochain numéro (sans incrémenter)
 */
function wh_prod_preview_number($type)
{
    $config = wh_prod_type_config($type);
    $year   = (int) date('Y');
    $next   = wh_effective_next_number(get_option($config['option'] . '_next_number'), get_option($config['option'] . '_year'), $year);

    return wh_format_group_number(get_option($config['option'] . '_prefix'), $next, $year);
}

/**
 * Attribue le numéro définitif d'un mouvement de production et avance son compteur
 */
function wh_prod_assign_number($type, $document_id)
{
    $CI     = &get_instance();
    $config = wh_prod_type_config($type);
    $prefix = get_option($config['option'] . '_prefix');
    $year   = wh_document_year($config['table'], $document_id);

    list($next, $advance) = wh_next_number_for_year(
        get_option($config['option'] . '_next_number'),
        get_option($config['option'] . '_year'),
        $year,
        $config['table'],
        $config['code_column'],
        $prefix
    );

    $code = wh_format_group_number($prefix, $next, $year);
    while (wh_document_code_exists($config['table'], $config['code_column'], $code, $document_id)) {
        $next++;
        $code = wh_format_group_number($prefix, $next, $year);
    }

    if ($advance) {
        update_option($config['option'] . '_next_number', $next + 1);
        update_option($config['option'] . '_year', $year);
    }

    $CI->db->where('id', $document_id);
    $CI->db->update($config['table'], [$config['code_column'] => $code]);

    return $code;
}

/**
 * Statut d'un mouvement : draft|confirmed|validated
 */
function wh_prod_status($document)
{
    return wh_delivery_wf_status($document);
}

function wh_prod_status_html($document)
{
    return wh_delivery_wf_status_html($document);
}

/**
 * Lien vers la fiche d'un document (réception / livraison / mouvement de production)
 */
function wh_document_link($kind, $id, $production_flow = 0)
{
    if ((int) $production_flow === 1) {
        return admin_url('warehouse/production/view/' . ($kind == 'receipt' ? WH_PROD_RECEPTION : WH_PROD_EXPORT) . '/' . $id);
    }

    return $kind == 'receipt' ? admin_url('warehouse/edit_purchase/' . $id) : admin_url('warehouse/edit_delivery/' . $id);
}

/* ---------------------------------------------------------------------------
 * Opérations non validées portant sur les mêmes articles
 * ------------------------------------------------------------------------- */

/**
 * Liste les documents non encore validés (réceptions, livraisons, exportations / réceptions de production)
 * contenant au moins un des articles donnés.
 *
 * @param  array  $commodity_ids id des articles
 * @param  string $exclude_kind  receipt|delivery : document en cours de modification à ignorer
 * @param  int    $exclude_id
 * @return array
 */
function wh_get_pending_operations_for_items($commodity_ids, $exclude_kind = '', $exclude_id = 0)
{
    $CI  = &get_instance();
    $ids = [];
    foreach ((array) $commodity_ids as $commodity_id) {
        if ((int) $commodity_id > 0) {
            $ids[(int) $commodity_id] = (int) $commodity_id;
        }
    }
    if (count($ids) == 0) {
        return [];
    }
    $in = implode(',', $ids);

    $operations = [];

    $sources = [
        'delivery' => [
            'table'  => db_prefix() . 'goods_delivery',
            'detail' => db_prefix() . 'goods_delivery_detail',
            'fk'     => 'goods_delivery_id',
            'code'   => 'goods_delivery_code',
        ],
        'receipt' => [
            'table'  => db_prefix() . 'goods_receipt',
            'detail' => db_prefix() . 'goods_receipt_detail',
            'fk'     => 'goods_receipt_id',
            'code'   => 'goods_receipt_code',
        ],
    ];

    foreach ($sources as $kind => $source) {
        $sql = 'SELECT doc.id, doc.' . $source['code'] . ' as code, doc.date_add, doc.approval, doc.wf_confirmed, doc.production_flow,
                       d.commodity_code as commodity_id, d.quantities, i.commodity_code as item_code, i.description as item_name
                FROM ' . $source['table'] . ' doc
                INNER JOIN ' . $source['detail'] . ' d ON d.' . $source['fk'] . ' = doc.id
                LEFT JOIN ' . db_prefix() . 'items i ON i.id = d.commodity_code
                WHERE doc.approval = 0 AND d.commodity_code IN (' . $in . ')';
        if ($exclude_kind == $kind && (int) $exclude_id > 0) {
            $sql .= ' AND doc.id != ' . (int) $exclude_id;
        }
        $sql .= ' ORDER BY doc.date_add ASC, doc.id ASC';

        foreach ($CI->db->query($sql)->result_array() as $row) {
            $key = $kind . '-' . $row['id'];
            if (!isset($operations[$key])) {
                if ((int) $row['production_flow'] === 1) {
                    $label = $kind == 'receipt' ? _l('wh_prod_reception_short') : _l('wh_prod_export_short');
                } else {
                    $label = $kind == 'receipt' ? _l('stock_import') : _l('stock_export');
                }
                $operations[$key] = [
                    'kind'      => $kind,
                    'id'        => (int) $row['id'],
                    'code'      => $row['code'],
                    'type'      => $label,
                    'date'      => _d($row['date_add']),
                    'status'    => wh_delivery_wf_status($row),
                    'status_html' => wh_delivery_wf_status_html($row),
                    'link'      => wh_document_link($kind, $row['id'], $row['production_flow']),
                    'items'     => [],
                ];
            }
            $operations[$key]['items'][] = trim($row['item_code'] . ' - ' . $row['item_name']) . ' (' . app_format_number((float) $row['quantities']) . ')';
        }
    }

    return array_values($operations);
}

/**
 * Identifiants d'articles saisis dans un formulaire (newitems / items, ou liste simple)
 */
function wh_extract_commodity_ids_from_post($post)
{
    $ids = [];
    foreach (['newitems', 'items'] as $key) {
        if (isset($post[$key]) && is_array($post[$key])) {
            foreach ($post[$key] as $line) {
                if (is_array($line) && isset($line['commodity_code']) && (int) $line['commodity_code'] > 0) {
                    $ids[] = (int) $line['commodity_code'];
                }
            }
        }
    }
    if (isset($post['commodity_ids']) && is_array($post['commodity_ids'])) {
        foreach ($post['commodity_ids'] as $id) {
            if ((int) $id > 0) {
                $ids[] = (int) $id;
            }
        }
    }

    return array_values(array_unique($ids));
}
