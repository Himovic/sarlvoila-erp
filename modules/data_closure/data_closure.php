<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Clôture des données
Description: Permet aux administrateurs de clôturer temporairement des périodes ou des opérations pour empêcher les modifications.
Version: 1.0.0
Requires at least: 2.3.*
*/

define('DATA_CLOSURE_MODULE_NAME', 'data_closure');

hooks()->add_action('admin_init', 'data_closure_module_init_menu_items');
hooks()->add_action('admin_init', 'data_closure_guard_locked_operations', 1);

register_activation_hook(DATA_CLOSURE_MODULE_NAME, 'data_closure_module_activation_hook');
register_language_files(DATA_CLOSURE_MODULE_NAME, [DATA_CLOSURE_MODULE_NAME]);

function data_closure_module_activation_hook()
{
    $CI = &get_instance();
    require_once(__DIR__ . '/install.php');
}

function data_closure_module_init_menu_items()
{
    if (!is_admin()) {
        return;
    }

    $CI = &get_instance();
    $menuItem = [
        'slug'     => 'data-closure',
        'name'     => _l('data_closure'),
        'href'     => admin_url('data_closure'),
        'position' => 62,
    ];

    $CI->app_menu->add_setup_menu_item('data-closure', $menuItem);
    $CI->app_menu->add_sidebar_children_item('utilities', array_merge($menuItem, [
        'position' => 31,
    ]));
}

function data_closure_guard_locked_operations()
{
    $CI = &get_instance();

    if (!$CI->input->post() || stripos($CI->uri->uri_string(), 'admin/data_closure') !== false) {
        return;
    }

    $CI->load->model(DATA_CLOSURE_MODULE_NAME . '/data_closure_model');
    $closure = $CI->data_closure_model->get_active_closure_for_request($CI->uri->uri_string(), $CI->input->post());

    if (!$closure) {
        return;
    }

    set_alert('warning', _l('data_closure_blocked_message', $closure->name, _dt($closure->end_at)));

    if ($CI->input->is_ajax_request()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => _l('data_closure_blocked_message', $closure->name, _dt($closure->end_at)),
        ]);
        exit;
    }

    redirect($_SERVER['HTTP_REFERER'] ?? admin_url());
}
