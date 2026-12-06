<?php

defined('BASEPATH') or exit('No direct script access allowed');

$is_export = $type == WH_PROD_EXPORT;
$config    = wh_prod_type_config($type);
$table     = $config['table'];
$code      = $config['code_column'];
$detail    = $config['detail'];
$fk        = $config['fk'];
$dept_col  = $is_export ? 'to_' : 'deliver_name';
$resp_col  = $is_export ? 'staff_id' : 'buyer_id';

$aColumns = [
    $table . '.' . $code,
    $table . '.date_add',
    $table . '.' . $dept_col,
    $table . '.' . $resp_col,
    '(SELECT COUNT(*) FROM ' . $detail . ' d WHERE d.' . $fk . ' = ' . $table . '.id) as nb_lines',
    '(SELECT SUM(d.quantities) FROM ' . $detail . ' d WHERE d.' . $fk . ' = ' . $table . '.id) as total_qty',
    $table . '.approval',
];

$where = ['AND ' . $table . '.production_flow = 1'];

$status = $this->ci->input->post('status');
if ($status == 'draft') {
    $where[] = 'AND ' . $table . '.approval = 0 AND ' . $table . '.wf_confirmed = 0';
} elseif ($status == 'confirmed') {
    $where[] = 'AND ' . $table . '.approval = 0 AND ' . $table . '.wf_confirmed = 1';
} elseif ($status == 'validated') {
    $where[] = 'AND ' . $table . '.approval = 1';
}

// visibilité des articles par rôle : documents contenant au moins un article autorisé
if (function_exists('voila_allowed_item_group_ids')) {
    $allowed = voila_allowed_item_group_ids();
    if (is_array($allowed)) {
        $where[] = 'AND EXISTS (SELECT 1 FROM ' . $detail . ' dd INNER JOIN ' . db_prefix() . 'items ii ON ii.id = dd.commodity_code WHERE dd.' . $fk . ' = ' . $table . '.id AND ii.group_id IN (' . implode(',', $allowed) . '))';
    }
}

$result  = data_tables_init($aColumns, 'id', $table, [], $where, [$table . '.id', $table . '.wf_confirmed']);
$output  = $result['output'];
$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row  = [];
    $id   = $aRow['id'];
    $link = admin_url('warehouse/production/view/' . $type . '/' . $id);

    $name = '<a href="' . $link . '" class="tw-font-medium">' . html_escape($aRow[$code]) . '</a>';
    $name .= '<div class="row-options">';
    $name .= '<a href="' . $link . '">' . _l('view') . '</a>';
    $name .= ' | <a href="' . admin_url('warehouse/production/pdf/' . $type . '/' . $id . '?output_type=I') . '" target="_blank">PDF</a>';
    $wf = wh_prod_status($aRow);
    if ($wf == 'draft' && (has_permission('warehouse', '', 'edit') || has_permission('warehouse', '', 'create') || is_admin())) {
        $name .= ' | <a href="' . admin_url('warehouse/production/form/' . $type . '/' . $id) . '">' . _l('edit') . '</a>';
    }
    if ($wf == 'draft' && wh_delivery_can('confirm')) {
        $name .= ' | <a href="' . admin_url('warehouse/production/confirm/' . $type . '/' . $id) . '" class="text-info _delete">' . _l('wh_wf_action_confirm') . '</a>';
    }
    if ($wf == 'confirmed' && wh_delivery_can('validate')) {
        $name .= ' | <a href="' . admin_url('warehouse/production/validate/' . $type . '/' . $id) . '" class="text-success _delete">' . _l('wh_wf_action_validate') . '</a>';
    }
    if ($wf != 'validated' && (has_permission('warehouse', '', 'delete') || is_admin())) {
        $name .= ' | <a href="' . admin_url('warehouse/production/delete/' . $type . '/' . $id) . '" class="text-danger _delete">' . _l('delete') . '</a>';
    }
    $name .= '</div>';

    $row[] = $name;
    $row[] = _d($aRow['date_add']);
    $row[] = html_escape($aRow[$dept_col]);
    $staff = (int) $aRow[$resp_col];
    $row[] = $staff > 0 ? staff_profile_image($staff, ['staff-profile-image-small']) . ' ' . get_staff_full_name($staff) : '';
    $row[] = (int) $aRow['nb_lines'];
    $row[] = app_format_number((float) $aRow['total_qty']);
    $row[] = wh_prod_status_html($aRow);

    $output['aaData'][] = $row;
}
