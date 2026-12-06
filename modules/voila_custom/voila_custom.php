<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: SARL VOILA - Personnalisations
Description: Facturation en BL, solde initial des clients, états globaux facturation / règlements, prix de vente des produits finis réservés au rôle Commercial.
Version: 1.0.0
Requires at least: 3.0.*
*/

define('VOILA_CUSTOM_MODULE_NAME', 'voila_custom');

register_activation_hook(VOILA_CUSTOM_MODULE_NAME, 'voila_custom_activation_hook');
register_language_files(VOILA_CUSTOM_MODULE_NAME, [VOILA_CUSTOM_MODULE_NAME]);

$CI = &get_instance();
$CI->load->helper(VOILA_CUSTOM_MODULE_NAME . '/voila_custom');
$CI->load->helper(VOILA_CUSTOM_MODULE_NAME . '/voila_item_visibility');

hooks()->add_action('admin_init', 'voila_ensure_schema', 1);
hooks()->add_action('admin_init', 'voila_register_permissions');
hooks()->add_action('admin_init', 'voila_init_menu_items');
hooks()->add_action('admin_init', 'voila_init_customer_profile_tab');
hooks()->add_action('app_admin_footer', 'voila_admin_footer_scripts');

// Facturation en BL
hooks()->add_filter('before_invoice_added', 'voila_before_invoice_added');
hooks()->add_filter('before_update_invoice', 'voila_before_update_invoice', 10, 2);
hooks()->add_action('after_invoice_added', 'voila_after_invoice_added', 20);
hooks()->add_action('invoice_updated', 'voila_after_invoice_updated', 20);

// Prix de vente des produits finis
hooks()->add_filter('before_item_created', 'voila_before_item_created');
hooks()->add_filter('before_update_item', 'voila_before_update_item', 10, 2);

function voila_custom_activation_hook()
{
    $CI = &get_instance();
    require_once __DIR__ . '/install.php';
}

/**
 * Menus : Ventes > Factures BL, Ventes > États globaux, Configuration > Paramètres SARL VOILA
 */
function voila_init_menu_items()
{
    $CI = &get_instance();

    if (staff_can('view', 'invoices') || staff_can('view_own', 'invoices')) {
        $CI->app_menu->add_sidebar_children_item('sales', [
            'slug'     => 'voila_bl_invoices',
            'name'     => _l('voila_bl_invoices'),
            'href'     => admin_url('invoices/list_invoices?document_type=bl'),
            'position' => 6,
        ]);
    }

    if (is_admin() || staff_can('view', 'voila_reports')) {
        $CI->app_menu->add_sidebar_children_item('sales', [
            'slug'     => 'voila_global_state_invoices',
            'name'     => _l('voila_global_state_invoices'),
            'href'     => admin_url('voila_custom/global_state?document_type=invoice'),
            'position' => 40,
        ]);
        $CI->app_menu->add_sidebar_children_item('sales', [
            'slug'     => 'voila_global_state_bl',
            'name'     => _l('voila_global_state_bl'),
            'href'     => admin_url('voila_custom/global_state?document_type=bl'),
            'position' => 41,
        ]);
    }

    if (is_admin()) {
        $CI->app_menu->add_setup_menu_item('voila-custom-settings', [
            'slug'     => 'voila-custom-settings',
            'name'     => _l('voila_settings'),
            'href'     => admin_url('voila_custom/settings'),
            'position' => 63,
        ]);
    }
}

/**
 * Onglet "Solde initial" dans la fiche client
 */
function voila_init_customer_profile_tab()
{
    if (!voila_can_view_opening_balance()) {
        return;
    }

    $CI = &get_instance();
    $CI->app_tabs->add_customer_profile_tab('voila_opening_balance', [
        'name'     => _l('voila_opening_balance'),
        'icon'     => 'fa fa-balance-scale',
        'view'     => 'voila_custom/client/opening_balance',
        'position' => 22,
        'badge'    => [],
    ]);
}

/* ---------------------------------------------------------------------------
 * Facturation en BL
 * ------------------------------------------------------------------------- */

function voila_before_invoice_added($hook)
{
    if (!voila_doc_type_supported()) {
        unset($hook['data']['document_type']);

        return $hook;
    }

    $type = voila_normalize_document_type($hook['data']['document_type'] ?? 'invoice');

    $hook['data']['document_type'] = $type;
    if ($type === 'bl') {
        $hook['data']['prefix'] = voila_bl_prefix();
    }

    return $hook;
}

function voila_before_update_invoice($hook, $id = null)
{
    // le type de document n'est jamais modifié après création
    unset($hook['data']['document_type']);

    return $hook;
}

/**
 * Facture BL créée : bon de livraison (brouillon) + notification des collaborateurs Inventaire
 */
function voila_after_invoice_added($invoice_id)
{
    if (!voila_is_bl_invoice($invoice_id)) {
        return;
    }

    voila_sync_bl_goods_delivery($invoice_id, false);
}

function voila_after_invoice_updated($hook)
{
    $invoice_id = is_array($hook) && isset($hook['id']) ? $hook['id'] : $hook;
    if (!$invoice_id || !voila_is_bl_invoice($invoice_id)) {
        return;
    }

    voila_sync_bl_goods_delivery($invoice_id, true);
}

/**
 * Crée / met à jour le bon de livraison d'inventaire lié à une facture BL
 */
function voila_sync_bl_goods_delivery($invoice_id, $is_update)
{
    $CI = &get_instance();

    if (!$CI->db->table_exists(db_prefix() . 'goods_delivery') || !function_exists('get_warehouse_option')) {
        voila_notify_inventory_bl($invoice_id, null);

        return;
    }

    $CI->load->model('warehouse/warehouse_model');
    $warehouse_auto = get_warehouse_option('auto_create_goods_delivery') == 1;

    // Le module Inventaire a déjà créé / mis à jour le bon de livraison (et notifié en mode workflow)
    if (!$warehouse_auto && get_option('voila_bl_auto_create_delivery') == 1) {
        if ($is_update) {
            $CI->db->where('invoice_id', $invoice_id);
            if ($CI->db->count_all_results(db_prefix() . 'goods_delivery') > 0) {
                $CI->warehouse_model->invoice_update_delete_goods_delivery_detail($invoice_id);
            }
        }
        $CI->warehouse_model->auto_create_goods_delivery_with_invoice($invoice_id, $is_update ? true : '');
    }

    $CI->db->where('invoice_id', $invoice_id);
    $CI->db->order_by('id', 'desc');
    $delivery = $CI->db->get(db_prefix() . 'goods_delivery')->row();

    // En mode workflow, le module Inventaire notifie déjà lors de la création du BL d'inventaire
    $already_notified = $delivery && function_exists('wh_delivery_workflow_enabled') && wh_delivery_workflow_enabled()
        && ($warehouse_auto || get_option('voila_bl_auto_create_delivery') == 1);

    if (!$already_notified) {
        voila_notify_inventory_bl($invoice_id, $delivery);
    }
}

/**
 * Notifie les collaborateurs Inventaire qu'une facture BL attend la libération du stock
 */
function voila_notify_inventory_bl($invoice_id, $delivery = null)
{
    $CI = &get_instance();

    $staff = [];
    if (function_exists('wh_get_inventory_staff_to_notify')) {
        $staff = wh_get_inventory_staff_to_notify();
    }

    $link = $delivery ? 'warehouse/manage_delivery/' . $delivery->id : 'invoices/list_invoices/' . $invoice_id . '?document_type=bl';

    $notified = [];
    foreach ($staff as $staff_id) {
        if ((int) $staff_id === (int) get_staff_user_id()) {
            continue;
        }
        if (add_notification([
            'description'     => 'voila_notification_bl_release_stock',
            'touserid'        => $staff_id,
            'link'            => $link,
            'additional_data' => serialize([format_invoice_number($invoice_id)]),
        ])) {
            $notified[] = $staff_id;
        }
    }
    if (count($notified) > 0) {
        pusher_trigger_notification($notified);
    }
}

/* ---------------------------------------------------------------------------
 * Prix de vente : seuls les collaborateurs "Commercial" les renseignent
 * ------------------------------------------------------------------------- */

function voila_before_item_created($data)
{
    return voila_filter_item_price_data($data, 0);
}

function voila_before_update_item($data, $itemid = null)
{
    return voila_filter_item_price_data($data, (int) $itemid);
}

/* ---------------------------------------------------------------------------
 * Scripts injectés dans l'administration
 * ------------------------------------------------------------------------- */

function voila_admin_footer_scripts()
{
    $CI  = &get_instance();
    $uri = $CI->uri->uri_string();

    // Formulaire de facture : type de document, prix BL, contrôle du numéro
    if (strpos($uri, 'admin/invoices/invoice') === 0) {
        $CI->load->view('voila_custom/invoice_form_js');
    }
}
