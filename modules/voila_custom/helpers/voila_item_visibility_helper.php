<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * SARL VOILA - Visibilité des articles par rôle
 *  - Commercial        : uniquement les produits finis
 *  - Approvisionnement : uniquement la matière première
 * Le paramétrage (rôle => groupes d'articles) se fait dans Configuration > SARL VOILA.
 * Les administrateurs et les rôles non paramétrés voient tous les articles.
 */

/**
 * Paramétrage par défaut : rôles dont le nom contient "commerc" => groupes "produit fini",
 * rôles dont le nom contient "approvision" => groupes "matière première".
 */
function voila_default_role_item_groups()
{
    $CI = &get_instance();

    $finished = function_exists('voila_finished_group_ids') ? voila_finished_group_ids() : [];

    $raw = [];
    $CI->db->select('id, name');
    foreach ($CI->db->get(db_prefix() . 'items_groups')->result_array() as $group) {
        $name = mb_strtolower($group['name'], 'UTF-8');
        if (strpos($name, 'mati') !== false && strpos($name, 'premi') !== false) {
            $raw[] = (int) $group['id'];
        }
    }

    $map = [];
    $CI->db->select('roleid, name');
    foreach ($CI->db->get(db_prefix() . 'roles')->result_array() as $role) {
        $name = mb_strtolower($role['name'], 'UTF-8');
        if (strpos($name, 'commerc') !== false && count($finished) > 0) {
            $map[(int) $role['roleid']] = array_values($finished);
        } elseif (strpos($name, 'approvision') !== false && count($raw) > 0) {
            $map[(int) $role['roleid']] = $raw;
        }
    }

    return $map;
}

/**
 * Paramétrage enregistré : [roleid => [group_id, ...]]
 */
function voila_role_item_groups()
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map     = [];
    $decoded = json_decode((string) get_option('voila_role_item_groups'), true);
    if (is_array($decoded)) {
        foreach ($decoded as $roleid => $groups) {
            $groups = array_values(array_filter(array_map('intval', (array) $groups)));
            if ((int) $roleid > 0 && count($groups) > 0) {
                $map[(int) $roleid] = $groups;
            }
        }
    }

    return $map;
}

/**
 * Groupes d'articles autorisés pour un membre du personnel
 * @return array|null null = aucune restriction
 */
function voila_allowed_item_group_ids($staff_id = null)
{
    static $cache = [];

    if (!function_exists('is_staff_logged_in') || (!$staff_id && !is_staff_logged_in())) {
        return null;
    }
    $staff_id = $staff_id ? (int) $staff_id : (int) get_staff_user_id();
    if (array_key_exists($staff_id, $cache)) {
        return $cache[$staff_id];
    }

    $cache[$staff_id] = null;
    if ($staff_id <= 0) {
        return null;
    }

    // Requête brute : ces fonctions sont appelées pendant la construction d'autres requêtes
    // (query builder), qui ne doivent pas être consommées ici.
    $CI    = &get_instance();
    $staff = $CI->db->query('SELECT admin, role FROM ' . db_prefix() . 'staff WHERE staffid = ' . (int) $staff_id)->row();
    if (!$staff || (int) $staff->admin === 1 || !$staff->role) {
        return null;
    }

    $map = voila_role_item_groups();
    if (isset($map[(int) $staff->role])) {
        $cache[$staff_id] = $map[(int) $staff->role];
    }

    return $cache[$staff_id];
}

/**
 * Le groupe d'articles est-il visible pour l'utilisateur courant ?
 */
function voila_item_group_allowed($group_id, $staff_id = null)
{
    $allowed = voila_allowed_item_group_ids($staff_id);

    return $allowed === null || in_array((int) $group_id, $allowed, true);
}

/**
 * L'article est-il visible pour l'utilisateur courant ?
 */
function voila_item_allowed($item_id)
{
    $allowed = voila_allowed_item_group_ids();
    if ($allowed === null) {
        return true;
    }
    $CI   = &get_instance();
    $item = $CI->db->query('SELECT group_id FROM ' . db_prefix() . 'items WHERE id = ' . (int) $item_id)->row();

    return $item && in_array((int) $item->group_id, $allowed, true);
}

/**
 * Condition SQL à ajouter à une requête sur les articles : ' AND <colonne> IN (...)' ou ''
 */
function voila_items_group_where_sql($column = 'group_id', $prefix = ' AND ')
{
    $allowed = voila_allowed_item_group_ids();
    if ($allowed === null) {
        return '';
    }

    return $prefix . $column . ' IN (' . implode(',', array_map('intval', $allowed)) . ')';
}

/**
 * Applique la restriction au query builder en cours
 */
function voila_db_where_allowed_item_groups($column = 'group_id')
{
    $allowed = voila_allowed_item_group_ids();
    if ($allowed === null) {
        return;
    }
    $CI = &get_instance();
    $CI->db->where_in($column, $allowed);
}

/**
 * Condition SQL pour les listes de documents (réceptions, livraisons...) :
 * le document doit contenir au moins un article visible.
 */
function voila_documents_item_groups_where($table, $detail_table, $fk)
{
    $allowed = voila_allowed_item_group_ids();
    if ($allowed === null) {
        return '';
    }

    return 'AND EXISTS (SELECT 1 FROM ' . $detail_table . ' voila_d INNER JOIN ' . db_prefix() . 'items voila_i ON voila_i.id = voila_d.commodity_code'
        . ' WHERE voila_d.' . $fk . ' = ' . $table . '.id AND voila_i.group_id IN (' . implode(',', array_map('intval', $allowed)) . '))';
}

/**
 * Filtre un tableau d'articles (lignes avec group_id ou id)
 */
function voila_filter_items_array($items)
{
    $allowed = voila_allowed_item_group_ids();
    if ($allowed === null || !is_array($items)) {
        return $items;
    }

    $filtered = [];
    foreach ($items as $key => $item) {
        $row = (array) $item;
        if (array_key_exists('group_id', $row)) {
            if (in_array((int) $row['group_id'], $allowed, true)) {
                $filtered[$key] = $item;
            }
        } elseif (isset($row['id']) && voila_item_allowed($row['id'])) {
            $filtered[$key] = $item;
        }
    }

    return $filtered;
}
