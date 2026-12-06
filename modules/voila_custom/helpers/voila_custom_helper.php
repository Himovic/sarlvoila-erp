<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Personnalisations SARL VOILA - fonctions communes
 */

define('VOILA_CUSTOM_SCHEMA_VERSION', '1.0.1');

/* ---------------------------------------------------------------------------
 * Schéma de base de données (idempotent)
 * ------------------------------------------------------------------------- */

function voila_ensure_schema($force = false)
{
    $CI = &get_instance();

    if (!$force && get_option('voila_custom_schema_version') == VOILA_CUSTOM_SCHEMA_VERSION) {
        return;
    }

    // Facture / Facture en BL
    if (!$CI->db->field_exists('document_type', db_prefix() . 'invoices')) {
        $CI->db->query('ALTER TABLE `' . db_prefix() . "invoices` ADD COLUMN `document_type` VARCHAR(20) NOT NULL DEFAULT 'invoice', ADD INDEX `voila_document_type` (`document_type`);");
    }

    // Prix de vente BL (le prix de vente "facturation" est la colonne standard `rate`)
    if (!$CI->db->field_exists('rate_bl', db_prefix() . 'items')) {
        $CI->db->query('ALTER TABLE `' . db_prefix() . 'items` ADD COLUMN `rate_bl` DECIMAL(15,2) NULL DEFAULT NULL;');
    }

    // Solde initial des clients
    $client_columns = [
        'opening_balance'      => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
        'opening_balance_date' => 'DATE NULL',
        'opening_balance_note' => 'TEXT NULL',
    ];
    foreach ($client_columns as $column => $definition) {
        if (!$CI->db->field_exists($column, db_prefix() . 'clients')) {
            $CI->db->query('ALTER TABLE `' . db_prefix() . 'clients` ADD COLUMN `' . $column . '` ' . $definition . ';');
        }
    }

    if (!$CI->db->table_exists(db_prefix() . 'voila_opening_balance_payments')) {
        $CI->db->query('CREATE TABLE `' . db_prefix() . "voila_opening_balance_payments` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `clientid` INT(11) NOT NULL,
            `amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
            `date` DATE NOT NULL,
            `paymentmode` VARCHAR(40) NULL,
            `transactionid` VARCHAR(191) NULL,
            `note` TEXT NULL,
            `addedfrom` INT(11) NULL,
            `datecreated` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `clientid` (`clientid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ';');
    }

    add_option('voila_bl_prefix', 'BL-', 1);
    add_option('voila_next_bl_number', 1, 1);
    add_option('voila_bl_auto_create_delivery', 1, 1);
    // groupes "produits finis" (JSON) ; vide = détection automatique (nom contenant "fini")
    add_option('voila_finished_product_groups', '', 1);
    // visibilité des articles par rôle (JSON roleid => [groupes]) : Commercial = produits finis, Approvisionnement = matière première
    if (get_option('voila_role_item_groups') === '' && function_exists('voila_default_role_item_groups')) {
        add_option('voila_role_item_groups', json_encode(voila_default_role_item_groups()), 1);
    }

    update_option('voila_custom_schema_version', VOILA_CUSTOM_SCHEMA_VERSION);
}

/* ---------------------------------------------------------------------------
 * Permissions (Configuration > Rôles)
 * ------------------------------------------------------------------------- */

function voila_register_permissions()
{
    register_staff_capabilities('voila_sale_prices', [
        'capabilities' => [
            'view' => _l('voila_cap_sale_prices_view'),
            'edit' => _l('voila_cap_sale_prices_edit'),
        ],
    ], _l('voila_feature_sale_prices'));

    register_staff_capabilities('voila_reports', [
        'capabilities' => [
            'view' => _l('voila_cap_reports_view'),
        ],
    ], _l('voila_feature_reports'));

    register_staff_capabilities('voila_opening_balance', [
        'capabilities' => [
            'view' => _l('permission_view'),
            'edit' => _l('voila_cap_opening_balance_edit'),
        ],
    ], _l('voila_feature_opening_balance'));
}

/* ---------------------------------------------------------------------------
 * Facture / Facture en BL
 * ------------------------------------------------------------------------- */

function voila_doc_type_supported()
{
    static $supported = null;
    if ($supported === null) {
        $supported = get_instance()->db->field_exists('document_type', db_prefix() . 'invoices');
    }

    return $supported;
}

function voila_normalize_document_type($type)
{
    return $type === 'bl' ? 'bl' : 'invoice';
}

/**
 * Type de document d'une facture (objet, tableau ou id)
 */
function voila_get_invoice_document_type($invoice)
{
    if (!voila_doc_type_supported()) {
        return 'invoice';
    }

    if (is_object($invoice) && isset($invoice->document_type)) {
        return voila_normalize_document_type($invoice->document_type);
    }
    if (is_array($invoice) && isset($invoice['document_type'])) {
        return voila_normalize_document_type($invoice['document_type']);
    }
    if (is_object($invoice) && isset($invoice->id)) {
        $invoice = $invoice->id;
    }

    if (is_numeric($invoice)) {
        $CI = &get_instance();
        $CI->db->select('document_type');
        $CI->db->where('id', $invoice);
        $row = $CI->db->get(db_prefix() . 'invoices')->row();

        return $row ? voila_normalize_document_type($row->document_type) : 'invoice';
    }

    return 'invoice';
}

function voila_is_bl_invoice($invoice)
{
    return voila_get_invoice_document_type($invoice) === 'bl';
}

/**
 * Option contenant le prochain numéro selon le type de document
 */
function voila_invoice_next_number_option($invoice_id = null, $document_type = null)
{
    if ($document_type === null && $invoice_id) {
        $document_type = voila_get_invoice_document_type($invoice_id);
    }

    return voila_normalize_document_type($document_type) === 'bl' ? 'voila_next_bl_number' : 'next_invoice_number';
}

function voila_bl_prefix()
{
    return get_option('voila_bl_prefix');
}

/**
 * Type de document demandé dans la requête courante (GET/POST)
 */
function voila_requested_document_type()
{
    $CI   = &get_instance();
    $type = $CI->input->post('document_type') ? $CI->input->post('document_type') : $CI->input->get('document_type');

    return voila_normalize_document_type($type);
}

function voila_document_label($document_type, $plural = false)
{
    if (voila_normalize_document_type($document_type) === 'bl') {
        return $plural ? _l('voila_bl_invoices') : _l('voila_bl_invoice');
    }

    return $plural ? _l('invoices') : _l('invoice');
}

/* ---------------------------------------------------------------------------
 * Prix de vente des produits finis (rôle Commercial)
 * ------------------------------------------------------------------------- */

/**
 * Identifiants des groupes "produits finis"
 */
function voila_finished_group_ids()
{
    static $ids = null;
    if ($ids !== null) {
        return $ids;
    }

    $ids    = [];
    $option = get_option('voila_finished_product_groups');
    if ($option !== '' && $option !== null) {
        $decoded = json_decode($option, true);
        if (is_array($decoded)) {
            $ids = array_map('intval', $decoded);

            return $ids;
        }
    }

    // détection automatique : groupes dont le nom contient "fini"
    $CI = &get_instance();
    $CI->db->select('id');
    $CI->db->like('name', 'fini');
    foreach ($CI->db->get(db_prefix() . 'items_groups')->result_array() as $row) {
        $ids[] = (int) $row['id'];
    }

    return $ids;
}

function voila_is_finished_group($group_id)
{
    return (int) $group_id > 0 && in_array((int) $group_id, voila_finished_group_ids(), true);
}

/**
 * L'article est-il un produit fini ? ($item : objet/tableau avec group_id ou id)
 */
function voila_is_finished_item($item)
{
    if (is_object($item)) {
        $item = (array) $item;
    }
    if (is_array($item) && array_key_exists('group_id', $item)) {
        return voila_is_finished_group($item['group_id']);
    }

    $id = is_array($item) ? ($item['id'] ?? ($item['itemid'] ?? 0)) : $item;
    if (!is_numeric($id) || $id <= 0) {
        return false;
    }

    $CI = &get_instance();
    $CI->db->select('group_id');
    $CI->db->where('id', $id);
    $row = $CI->db->get(db_prefix() . 'items')->row();

    return $row ? voila_is_finished_group($row->group_id) : false;
}

function voila_can_view_sale_prices($staff_id = '')
{
    if (is_admin($staff_id)) {
        return true;
    }

    return staff_can('view', 'voila_sale_prices', $staff_id) || staff_can('edit', 'voila_sale_prices', $staff_id);
}

function voila_can_edit_sale_prices($staff_id = '')
{
    if (is_admin($staff_id)) {
        return true;
    }

    return staff_can('edit', 'voila_sale_prices', $staff_id);
}

/**
 * Le collaborateur connecté peut-il voir le prix de vente de cet article ?
 */
function voila_can_view_item_price($item)
{
    return voila_can_view_sale_prices() || !voila_is_finished_item($item);
}

function voila_can_edit_item_price($item)
{
    return voila_can_edit_sale_prices() || !voila_is_finished_item($item);
}

/**
 * Valeur masquée affichée à la place d'un prix caché
 */
function voila_hidden_price_html()
{
    return '<span class="text-muted" data-toggle="tooltip" title="' . _l('voila_price_hidden_tooltip') . '"><i class="fa fa-lock"></i></span>';
}

/**
 * Retire les prix de vente d'un tableau de données d'article quand le collaborateur n'a pas le droit
 * de les renseigner (produits finis).
 * @param  array   $data    données postées
 * @param  integer $item_id article existant (0 = création)
 */
function voila_filter_item_price_data($data, $item_id = 0)
{
    $new_group = isset($data['group_id']) ? $data['group_id'] : null;

    $old_is_finished = $item_id ? voila_is_finished_item($item_id) : false;
    $new_is_finished = $new_group !== null ? voila_is_finished_group($new_group) : $old_is_finished;

    if (array_key_exists('rate_bl', $data)) {
        $data['rate_bl'] = ($data['rate_bl'] === '' || $data['rate_bl'] === null) ? null : $data['rate_bl'];
    }

    if (voila_can_edit_sale_prices() || (!$old_is_finished && !$new_is_finished)) {
        return $data;
    }

    // Produit fini sans droit "Commercial" : les prix existants sont conservés
    unset($data['rate'], $data['rate_bl']);
    foreach (array_keys($data) as $key) {
        if (strpos($key, 'rate_currency_') === 0) {
            unset($data[$key]);
        }
    }
    if (!$item_id) {
        $data['rate'] = 0;
    }

    return $data;
}

/* ---------------------------------------------------------------------------
 * Solde initial client
 * ------------------------------------------------------------------------- */

function voila_opening_balance_supported()
{
    static $supported = null;
    if ($supported === null) {
        $supported = get_instance()->db->field_exists('opening_balance', db_prefix() . 'clients');
    }

    return $supported;
}

/**
 * @return array ['amount' => solde initial, 'paid' => réglé, 'remaining' => reste]
 */
function voila_client_opening_balance($clientid)
{
    $result = ['amount' => 0, 'paid' => 0, 'remaining' => 0, 'date' => null, 'note' => ''];
    if (!voila_opening_balance_supported()) {
        return $result;
    }

    $CI = &get_instance();
    $CI->db->select('opening_balance, opening_balance_date, opening_balance_note');
    $CI->db->where('userid', $clientid);
    $client = $CI->db->get(db_prefix() . 'clients')->row();
    if (!$client) {
        return $result;
    }

    $CI->db->select_sum('amount');
    $CI->db->where('clientid', $clientid);
    $paid = (float) $CI->db->get(db_prefix() . 'voila_opening_balance_payments')->row()->amount;

    $result['amount']    = (float) $client->opening_balance;
    $result['paid']      = $paid;
    $result['remaining'] = max(0, round($result['amount'] - $paid, 2));
    $result['date']      = $client->opening_balance_date;
    $result['note']      = $client->opening_balance_note;

    return $result;
}

function voila_can_view_opening_balance()
{
    return is_admin() || staff_can('view', 'voila_opening_balance') || staff_can('edit', 'voila_opening_balance');
}

function voila_can_edit_opening_balance()
{
    return is_admin() || staff_can('edit', 'voila_opening_balance');
}
