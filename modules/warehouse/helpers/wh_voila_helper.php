<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Personnalisations SARL VOILA - module Inventaire (Warehouse)
 *  - Workflow des bons de livraison : Brouillon -> Confirmé -> Validé (le stock bouge à la validation)
 *  - Permissions par rôle : modifier / confirmer / valider les bons de livraison
 *  - Numérotation des bons de réception / livraison par groupe de produits
 */

define('WH_VOILA_SCHEMA_VERSION', '1.0.4');
define('WH_VOILA_DELIVERY_FEATURE', 'warehouse_delivery');

/**
 * Crée / met à jour les colonnes et tables nécessaires (idempotent).
 * Exécuté à l'activation du module et au premier chargement admin après mise à jour.
 */
function wh_voila_ensure_schema($force = false)
{
    $CI = &get_instance();

    if (!$force && get_option('wh_voila_schema_version') == WH_VOILA_SCHEMA_VERSION) {
        return;
    }

    if (!$CI->db->table_exists(db_prefix() . 'goods_delivery') || !$CI->db->table_exists(db_prefix() . 'goods_receipt')) {
        return;
    }

    $delivery_columns = [
        'wf_confirmed'       => 'TINYINT(1) NOT NULL DEFAULT 0',
        'wf_confirmed_by'    => 'INT(11) NULL',
        'wf_confirmed_at'    => 'DATETIME NULL',
        'wf_validated_by'    => 'INT(11) NULL',
        'wf_validated_at'    => 'DATETIME NULL',
        'commodity_group_id' => 'INT(11) NULL',
    ];
    foreach ($delivery_columns as $column => $definition) {
        if (!$CI->db->field_exists($column, db_prefix() . 'goods_delivery')) {
            $CI->db->query('ALTER TABLE `' . db_prefix() . 'goods_delivery` ADD COLUMN `' . $column . '` ' . $definition . ';');
        }
    }

    if (!$CI->db->field_exists('commodity_group_id', db_prefix() . 'goods_receipt')) {
        $CI->db->query('ALTER TABLE `' . db_prefix() . 'goods_receipt` ADD COLUMN `commodity_group_id` INT(11) NULL;');
    }

    if (!$CI->db->table_exists(db_prefix() . 'wh_group_numbering')) {
        $CI->db->query('CREATE TABLE `' . db_prefix() . "wh_group_numbering` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `group_id` INT(11) NOT NULL,
            `receipt_prefix` VARCHAR(50) NULL,
            `receipt_next_number` INT(11) NOT NULL DEFAULT 1,
            `delivery_prefix` VARCHAR(50) NULL,
            `delivery_next_number` INT(11) NOT NULL DEFAULT 1,
            PRIMARY KEY (`id`),
            UNIQUE KEY `group_id` (`group_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ';');
    }

    // Année de référence des compteurs (remise à 1 chaque nouvelle année)
    foreach (['receipt_year', 'delivery_year'] as $column) {
        if (!$CI->db->field_exists($column, db_prefix() . 'wh_group_numbering')) {
            $CI->db->query('ALTER TABLE `' . db_prefix() . 'wh_group_numbering` ADD COLUMN `' . $column . '` INT(11) NULL;');
        }
    }

    // Workflow Confirmer / Valider activé par défaut
    add_option('wh_delivery_confirm_validate_workflow', 1, 1);
    // Numérotation par groupe de produits activée par défaut
    add_option('wh_numbering_by_commodity_group', 1, 1);
    add_option('wh_group_number_padding', 0, 1);
    // Numéro au format PREFIXE-N/AAAA, compteur remis à 1 chaque année
    add_option('wh_number_include_year', 1, 1);
    add_option('wh_global_receipt_number_year', '', 1);
    add_option('wh_global_delivery_number_year', '', 1);

    // Mouvements de production, dépôt unique, alerte des opérations non validées
    if (function_exists('wh_voila_production_schema')) {
        wh_voila_production_schema();
    }

    update_option('wh_voila_schema_version', WH_VOILA_SCHEMA_VERSION);
}

/**
 * Permissions par rôle pour les bons de livraison (Configuration > Rôles)
 */
function wh_voila_register_permissions()
{
    $capabilities                 = [];
    $capabilities['capabilities'] = [
        'wh_delivery_edit'     => _l('wh_cap_delivery_edit'),
        'wh_delivery_confirm'  => _l('wh_cap_delivery_confirm'),
        'wh_delivery_validate' => _l('wh_cap_delivery_validate'),
        'wh_delivery_notified' => _l('wh_cap_delivery_notified'),
    ];

    register_staff_capabilities(WH_VOILA_DELIVERY_FEATURE, $capabilities, _l('wh_delivery_permissions_feature'));
}

/**
 * Workflow actif ?
 */
function wh_delivery_workflow_enabled()
{
    return (int) get_option('wh_delivery_confirm_validate_workflow') === 1;
}

/**
 * Vérifie un droit du workflow BL
 * @param  string $action edit|confirm|validate
 */
function wh_delivery_can($action, $staff_id = '')
{
    if (is_admin($staff_id)) {
        return true;
    }

    return staff_can('wh_delivery_' . $action, WH_VOILA_DELIVERY_FEATURE, $staff_id);
}

/**
 * Statut lisible d'un bon de livraison
 * @return string draft|confirmed|validated|rejected
 */
function wh_delivery_wf_status($goods_delivery)
{
    $goods_delivery = (array) $goods_delivery;
    $approval       = isset($goods_delivery['approval']) ? (int) $goods_delivery['approval'] : 0;

    if ($approval === 1) {
        return 'validated';
    }
    if ($approval === -1) {
        return 'rejected';
    }
    if (!empty($goods_delivery['wf_confirmed'])) {
        return 'confirmed';
    }

    return 'draft';
}

/**
 * Badge HTML du statut
 */
function wh_delivery_wf_status_html($goods_delivery)
{
    $status = wh_delivery_wf_status($goods_delivery);

    $map = [
        'draft'     => ['label-warning', _l('wh_wf_status_draft')],
        'confirmed' => ['label-info', _l('wh_wf_status_confirmed')],
        'validated' => ['label-success', _l('wh_wf_status_validated')],
        'rejected'  => ['label-danger', _l('reject')],
    ];

    return '<span class="label ' . $map[$status][0] . '">' . $map[$status][1] . '</span>';
}

/**
 * Liste des membres du personnel ayant au moins un des droits demandés (+ administrateurs si $include_admins)
 */
function wh_get_staff_ids_with_capabilities($feature, $capabilities, $include_admins = false)
{
    $CI  = &get_instance();
    $ids = [];

    if (count($capabilities) > 0) {
        $CI->db->select(db_prefix() . 'staff_permissions.staff_id');
        $CI->db->from(db_prefix() . 'staff_permissions');
        $CI->db->join(db_prefix() . 'staff', db_prefix() . 'staff.staffid = ' . db_prefix() . 'staff_permissions.staff_id');
        $CI->db->where(db_prefix() . 'staff_permissions.feature', $feature);
        $CI->db->where_in(db_prefix() . 'staff_permissions.capability', $capabilities);
        $CI->db->where(db_prefix() . 'staff.active', 1);
        foreach ($CI->db->get()->result_array() as $row) {
            $ids[] = (int) $row['staff_id'];
        }
    }

    if ($include_admins) {
        $CI->db->select('staffid');
        $CI->db->where('admin', 1);
        $CI->db->where('active', 1);
        foreach ($CI->db->get(db_prefix() . 'staff')->result_array() as $row) {
            $ids[] = (int) $row['staffid'];
        }
    }

    return array_values(array_unique($ids));
}

/**
 * Envoie une notification (cloche Perfex) à une liste de membres
 * @param  array  $staff_ids
 * @param  string $description clé de langue
 * @param  string $link        lien relatif à admin_url()
 * @param  array  $params      paramètres de la clé de langue
 */
function wh_voila_notify_staff($staff_ids, $description, $link, $params = [])
{
    $notified_users = [];
    foreach ($staff_ids as $staff_id) {
        if ((int) $staff_id === (int) get_staff_user_id()) {
            continue;
        }
        $notified = add_notification([
            'description'     => $description,
            'touserid'        => $staff_id,
            'link'            => $link,
            'additional_data' => serialize($params),
        ]);
        if ($notified) {
            $notified_users[] = $staff_id;
        }
    }

    if (count($notified_users) > 0) {
        pusher_trigger_notification($notified_users);
    }

    return $notified_users;
}

/**
 * Collaborateurs "Inventaire" à notifier pour libérer le stock :
 * ceux qui peuvent confirmer / valider les BL ou qui ont le droit "être notifié".
 */
function wh_get_inventory_staff_to_notify()
{
    $staff = wh_get_staff_ids_with_capabilities(
        WH_VOILA_DELIVERY_FEATURE,
        ['wh_delivery_confirm', 'wh_delivery_validate', 'wh_delivery_notified']
    );

    if (count($staff) == 0) {
        // aucun rôle "Bons de livraison" paramétré : collaborateurs ayant les droits de création / modification de l'inventaire
        $staff = wh_get_staff_ids_with_capabilities('warehouse', ['create', 'edit']);
    }

    return $staff;
}

/* ---------------------------------------------------------------------------
 * Numérotation par groupe de produits
 * ------------------------------------------------------------------------- */

/**
 * Numérotation par groupe active ?
 */
function wh_numbering_by_group_enabled()
{
    return (int) get_option('wh_numbering_by_commodity_group') === 1;
}

/**
 * Groupes de produits avec leur paramétrage de numérotation
 */
function wh_get_group_numbering_list()
{
    $CI = &get_instance();
    $CI->db->select(db_prefix() . 'items_groups.id as group_id, ' . db_prefix() . 'items_groups.name as group_name, ' . db_prefix() . 'items_groups.commodity_group_code, n.receipt_prefix, n.receipt_next_number, n.receipt_year, n.delivery_prefix, n.delivery_next_number, n.delivery_year');
    $CI->db->from(db_prefix() . 'items_groups');
    $CI->db->join(db_prefix() . 'wh_group_numbering as n', 'n.group_id = ' . db_prefix() . 'items_groups.id', 'left');
    $CI->db->order_by(db_prefix() . 'items_groups.name', 'asc');
    $rows = $CI->db->get()->result_array();

    foreach ($rows as &$row) {
        $defaults = wh_group_numbering_defaults($row);
        if ($row['receipt_prefix'] === null) {
            $row['receipt_prefix']      = $defaults['receipt_prefix'];
            $row['receipt_next_number'] = 1;
        }
        if ($row['delivery_prefix'] === null) {
            $row['delivery_prefix']      = $defaults['delivery_prefix'];
            $row['delivery_next_number'] = 1;
        }
        // nouvel exercice : le compteur repart à 1
        $row['receipt_next_number']  = wh_effective_next_number($row['receipt_next_number'], $row['receipt_year'] ?? null, date('Y'));
        $row['delivery_next_number'] = wh_effective_next_number($row['delivery_next_number'], $row['delivery_year'] ?? null, date('Y'));
    }

    return $rows;
}

/**
 * Préfixes par défaut d'un groupe : <préfixe global>-<code groupe>-
 */
function wh_group_numbering_defaults($group)
{
    $group = (array) $group;
    $code  = '';
    if (!empty($group['commodity_group_code'])) {
        $code = $group['commodity_group_code'];
    } elseif (!empty($group['group_name'])) {
        $code = wh_group_code_from_name($group['group_name']);
    } elseif (!empty($group['name'])) {
        $code = wh_group_code_from_name($group['name']);
    }
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

    $receipt_prefix  = get_warehouse_option('inventory_received_number_prefix');
    $delivery_prefix = get_warehouse_option('inventory_delivery_number_prefix');

    return [
        'receipt_prefix'  => $receipt_prefix . ($code != '' ? '-' . $code . '-' : ''),
        'delivery_prefix' => $delivery_prefix . ($code != '' ? '-' . $code . '-' : ''),
    ];
}

/**
 * "Matière première" => "MP", "Produit fini" => "PF"
 */
function wh_group_code_from_name($name)
{
    $name  = trim($name);
    $name  = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) : $name;
    $words = preg_split('/[\s\-_]+/', (string) $name);
    $code  = '';
    foreach ($words as $word) {
        $word = preg_replace('/[^A-Za-z0-9]/', '', $word);
        if ($word !== '') {
            $code .= substr($word, 0, 1);
        }
    }

    return strtoupper($code);
}

/**
 * Enregistre le paramétrage de numérotation des groupes
 * @param array $settings [group_id => [receipt_prefix, receipt_next_number, delivery_prefix, delivery_next_number]]
 */
function wh_save_group_numbering($settings)
{
    $CI       = &get_instance();
    $affected = 0;

    foreach ($settings as $group_id => $values) {
        $group_id = (int) $group_id;
        if ($group_id <= 0) {
            continue;
        }
        $row = [
            'group_id'             => $group_id,
            'receipt_prefix'       => isset($values['receipt_prefix']) ? trim($values['receipt_prefix']) : '',
            'receipt_next_number'  => max(1, (int) ($values['receipt_next_number'] ?? 1)),
            'delivery_prefix'      => isset($values['delivery_prefix']) ? trim($values['delivery_prefix']) : '',
            'delivery_next_number' => max(1, (int) ($values['delivery_next_number'] ?? 1)),
        ];
        if (wh_number_include_year()) {
            // les compteurs saisis s'appliquent à l'année en cours
            $row['receipt_year']  = (int) date('Y');
            $row['delivery_year'] = (int) date('Y');
        }

        $CI->db->where('group_id', $group_id);
        $exists = $CI->db->get(db_prefix() . 'wh_group_numbering')->row();
        if ($exists) {
            $CI->db->where('id', $exists->id);
            $CI->db->update(db_prefix() . 'wh_group_numbering', $row);
        } else {
            $CI->db->insert(db_prefix() . 'wh_group_numbering', $row);
        }
        $affected += $CI->db->affected_rows();
    }

    return $affected > 0;
}

/**
 * Ligne de numérotation d'un groupe (créée avec les valeurs par défaut si absente)
 */
function wh_get_group_numbering_row($group_id)
{
    $CI = &get_instance();
    $CI->db->where('group_id', (int) $group_id);
    $row = $CI->db->get(db_prefix() . 'wh_group_numbering')->row();
    if ($row) {
        return $row;
    }

    $CI->db->where('id', (int) $group_id);
    $group = $CI->db->get(db_prefix() . 'items_groups')->row();
    if (!$group) {
        return false;
    }

    $defaults = wh_group_numbering_defaults($group);
    $CI->db->insert(db_prefix() . 'wh_group_numbering', [
        'group_id'             => (int) $group_id,
        'receipt_prefix'       => $defaults['receipt_prefix'],
        'receipt_next_number'  => 1,
        'delivery_prefix'      => $defaults['delivery_prefix'],
        'delivery_next_number' => 1,
    ]);

    $CI->db->where('group_id', (int) $group_id);

    return $CI->db->get(db_prefix() . 'wh_group_numbering')->row();
}

/**
 * Détermine le groupe dominant des articles d'un document
 * @param  string $type receipt|delivery
 */
function wh_detect_document_group($type, $document_id)
{
    $CI = &get_instance();

    if ($type == 'receipt') {
        $detail_table = db_prefix() . 'goods_receipt_detail';
        $fk           = 'goods_receipt_id';
    } else {
        $detail_table = db_prefix() . 'goods_delivery_detail';
        $fk           = 'goods_delivery_id';
    }

    $sql = 'SELECT i.group_id, COUNT(*) as nb FROM ' . $detail_table . ' d
            INNER JOIN ' . db_prefix() . 'items i ON i.id = d.commodity_code
            WHERE d.' . $fk . ' = ' . (int) $document_id . ' AND i.group_id IS NOT NULL AND i.group_id > 0
            GROUP BY i.group_id ORDER BY nb DESC, MIN(d.id) ASC LIMIT 1';
    $row = $CI->db->query($sql)->row();

    return $row ? (int) $row->group_id : 0;
}

/**
 * Formate le numéro : préfixe + numéro (avec bourrage de zéros optionnel)
 */
function wh_format_group_number($prefix, $number, $year = null)
{
    $padding = (int) get_option('wh_group_number_padding');
    if ($padding > 0) {
        $number = str_pad((string) $number, $padding, '0', STR_PAD_LEFT);
    }

    $code = $prefix . $number;
    if (wh_number_include_year()) {
        $code .= '/' . ($year ? (int) $year : date('Y'));
    }

    return $code;
}

/**
 * Numéro au format PREFIXE-N/AAAA avec remise à 1 chaque année ?
 */
function wh_number_include_year()
{
    return (int) get_option('wh_number_include_year') === 1;
}

/**
 * Prochain numéro effectif pour une année donnée :
 * le compteur enregistré n'est valable que pour son année, il repart à 1 l'année suivante.
 */
function wh_effective_next_number($stored_next, $stored_year, $year)
{
    if (!wh_number_include_year()) {
        return max(1, (int) $stored_next);
    }
    if ($stored_year === null || $stored_year === '' || (int) $stored_year === (int) $year) {
        return max(1, (int) $stored_next);
    }

    return 1;
}

/**
 * Année d'un document (date du bon), à défaut l'année en cours
 */
function wh_document_year($table, $document_id)
{
    $CI = &get_instance();
    $CI->db->select('date_add');
    $CI->db->where('id', $document_id);
    $row = $CI->db->get($table)->row();
    if ($row && !empty($row->date_add) && strtotime($row->date_add)) {
        return (int) date('Y', strtotime($row->date_add));
    }

    return (int) date('Y');
}

/**
 * Plus grand numéro déjà attribué pour un préfixe et une année (ex. "XK-PF-" et 2026 => 175)
 */
function wh_max_number_for_year($table, $code_column, $prefix, $year)
{
    $CI     = &get_instance();
    $suffix = '/' . (int) $year;
    $CI->db->select($code_column);
    $CI->db->like($code_column, $prefix, 'after');
    $CI->db->like($code_column, $suffix, 'before');
    $max = 0;
    foreach ($CI->db->get($table)->result_array() as $row) {
        $middle = substr($row[$code_column], strlen($prefix), -strlen($suffix));
        if ($middle !== '' && ctype_digit($middle)) {
            $max = max($max, (int) $middle);
        }
    }

    return $max;
}

/**
 * Calcule le numéro suivant pour l'année du document et indique s'il faut avancer le compteur enregistré.
 * @return array [numéro, avancer_le_compteur (bool)]
 */
function wh_next_number_for_year($stored_next, $stored_year, $year, $table, $code_column, $prefix)
{
    if (!wh_number_include_year()) {
        return [max(1, (int) $stored_next), true];
    }

    $current = ($stored_year === null || $stored_year === '') ? (int) date('Y') : (int) $stored_year;

    if ((int) $year === $current) {
        return [max(1, (int) $stored_next), true];
    }
    if ((int) $year > $current) {
        // nouvelle année : on repart à 1
        return [1, true];
    }

    // document antidaté sur une année close : suite des numéros de cette année, compteur courant inchangé
    return [wh_max_number_for_year($table, $code_column, $prefix, $year) + 1, false];
}

/**
 * Attribue le numéro définitif d'un bon de réception / livraison et incrémente le bon compteur.
 * A appeler juste après l'insertion du document et de ses lignes (remplace l'incrémentation globale).
 *
 * @param  string  $type        receipt|delivery
 * @param  integer $document_id
 * @param  integer $group_id    groupe choisi dans le formulaire (0 = auto)
 * @return string  numéro attribué
 */
function wh_assign_document_number($type, $document_id, $group_id = 0)
{
    $CI = &get_instance();

    if ($type == 'receipt') {
        $table        = db_prefix() . 'goods_receipt';
        $code_column  = 'goods_receipt_code';
        $global_next  = 'next_inventory_received_mumber';
        $prefix_col   = 'receipt_prefix';
        $next_col     = 'receipt_next_number';
    } else {
        $table        = db_prefix() . 'goods_delivery';
        $code_column  = 'goods_delivery_code';
        $global_next  = 'next_inventory_delivery_mumber';
        $prefix_col   = 'delivery_prefix';
        $next_col     = 'delivery_next_number';
    }

    $group_id = (int) $group_id;
    if ($group_id <= 0) {
        $group_id = wh_detect_document_group($type, $document_id);
    }

    $numbering = false;
    if (wh_numbering_by_group_enabled() && $group_id > 0) {
        $numbering = wh_get_group_numbering_row($group_id);
    }

    $year     = wh_document_year($table, $document_id);
    $year_col = $type == 'receipt' ? 'receipt_year' : 'delivery_year';

    if ($numbering) {
        $prefix = $numbering->{$prefix_col};
        list($next, $advance) = wh_next_number_for_year($numbering->{$next_col}, $numbering->{$year_col} ?? null, $year, $table, $code_column, $prefix);
        $code = wh_format_group_number($prefix, $next, $year);

        // Garantit l'unicité du numéro
        while (wh_document_code_exists($table, $code_column, $code, $document_id)) {
            $next++;
            $code = wh_format_group_number($prefix, $next, $year);
        }

        if ($advance) {
            $update = [$next_col => $next + 1];
            if (wh_number_include_year()) {
                $update[$year_col] = $year;
            }
            $CI->db->where('id', $numbering->id);
            $CI->db->update(db_prefix() . 'wh_group_numbering', $update);
        }

        $CI->db->where('id', $document_id);
        $CI->db->update($table, [$code_column => $code, 'commodity_group_id' => $group_id]);

        return $code;
    }

    // Numérotation globale
    $CI->db->where('id', $document_id);
    $CI->db->update($table, ['commodity_group_id' => $group_id > 0 ? $group_id : null]);

    if (!wh_number_include_year()) {
        // comportement d'origine : numéro attribué à l'insertion, compteur + 1
        $CI->db->where('id', $document_id);
        $document = $CI->db->get($table)->row();
        $code     = $document ? $document->{$code_column} : '';

        update_option($global_next, (int) get_warehouse_option($global_next) + 1);

        return $code;
    }

    $prefix      = $type == 'receipt' ? get_warehouse_option('inventory_received_number_prefix') : get_warehouse_option('inventory_delivery_number_prefix');
    $year_option = $type == 'receipt' ? 'wh_global_receipt_number_year' : 'wh_global_delivery_number_year';

    list($next, $advance) = wh_next_number_for_year(get_warehouse_option($global_next), get_option($year_option), $year, $table, $code_column, $prefix);
    $code = wh_format_group_number($prefix, $next, $year);
    while (wh_document_code_exists($table, $code_column, $code, $document_id)) {
        $next++;
        $code = wh_format_group_number($prefix, $next, $year);
    }

    if ($advance) {
        update_option($global_next, $next + 1);
        update_option($year_option, $year);
    }

    $CI->db->where('id', $document_id);
    $CI->db->update($table, [$code_column => $code]);

    return $code;
}

function wh_document_code_exists($table, $code_column, $code, $exclude_id)
{
    $CI = &get_instance();
    $CI->db->where($code_column, $code);
    $CI->db->where('id !=', (int) $exclude_id);

    return $CI->db->count_all_results($table) > 0;
}

/**
 * Aperçu du prochain numéro (sans incrémenter)
 */
function wh_preview_document_number($type, $group_id = 0)
{
    $group_id = (int) $group_id;
    $year     = (int) date('Y');
    if (wh_numbering_by_group_enabled() && $group_id > 0) {
        $numbering = wh_get_group_numbering_row($group_id);
        if ($numbering) {
            if ($type == 'receipt') {
                return wh_format_group_number($numbering->receipt_prefix, wh_effective_next_number($numbering->receipt_next_number, $numbering->receipt_year ?? null, $year), $year);
            }

            return wh_format_group_number($numbering->delivery_prefix, wh_effective_next_number($numbering->delivery_next_number, $numbering->delivery_year ?? null, $year), $year);
        }
    }

    if ($type == 'receipt') {
        $next = wh_effective_next_number(get_warehouse_option('next_inventory_received_mumber'), get_option('wh_global_receipt_number_year'), $year);

        return wh_number_include_year()
            ? wh_format_group_number(get_warehouse_option('inventory_received_number_prefix'), $next, $year)
            : get_warehouse_option('inventory_received_number_prefix') . get_warehouse_option('next_inventory_received_mumber');
    }

    $next = wh_effective_next_number(get_warehouse_option('next_inventory_delivery_mumber'), get_option('wh_global_delivery_number_year'), $year);

    return wh_number_include_year()
        ? wh_format_group_number(get_warehouse_option('inventory_delivery_number_prefix'), $next, $year)
        : get_warehouse_option('inventory_delivery_number_prefix') . get_warehouse_option('next_inventory_delivery_mumber');
}

/**
 * Liste des groupes de produits (pour les formulaires)
 */
function wh_get_commodity_groups_for_select()
{
    $CI = &get_instance();
    $CI->db->select('id, name');
    $CI->db->order_by('name', 'asc');

    return $CI->db->get(db_prefix() . 'items_groups')->result_array();
}
