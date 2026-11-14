<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Rapport d'évaluation des stocks - PDF détaillé (SARL VOILA)
 * Variables : $pdf, $report_data
 */
$show_sale = !function_exists('voila_can_view_sale_prices') || voila_can_view_sale_prices();

// Colonnes : clé => [largeur %, libellé, alignement]
$columns = [
    'num'            => [3, '#', 'center'],
    'commodity_code' => [8, _l('commodity_code'), 'left'],
    'commodity_name' => [17, _l('commodity_name'), 'left'],
    'unit_name'      => [5, _l('unit_name'), 'center'],
    'opening'        => [7, _l('wh_report_opening_qty'), 'right'],
    'import'         => [7, _l('wh_report_in_qty'), 'right'],
    'export'         => [7, _l('wh_report_out_qty'), 'right'],
    'closing'        => [7, _l('wh_report_closing_qty'), 'right'],
    'purchase_price' => [8, _l('purchase_price'), 'right'],
    'purchase_value' => [9, _l('wh_report_stock_value_purchase'), 'right'],
    'rate'           => [7, _l('rate'), 'right'],
    'sale_value'     => [8, _l('wh_report_stock_value_sale'), 'right'],
    'profit'         => [7, _l('expected_profit'), 'right'],
];
if (!$show_sale) {
    unset($columns['rate'], $columns['sale_value'], $columns['profit']);
    $columns['commodity_name'][0] = 30;
    $columns['purchase_value'][0] = 16;
}

$format = function ($key, $value) {
    if (in_array($key, ['opening', 'import', 'export', 'closing'])) {
        return app_format_number($value, true);
    }
    if (in_array($key, ['purchase_price', 'purchase_value', 'rate', 'sale_value', 'profit'])) {
        return app_format_money((float) $value, '');
    }

    return e($value);
};

/**
 * Ligne de tableau ; $label occupe les 4 premières colonnes si fourni (lignes de totaux)
 */
$build_row = function ($values, $style = '', $label = null) use ($columns, $format) {
    $html  = '<tr nobr="true">';
    $first = ['num', 'commodity_code', 'commodity_name', 'unit_name'];
    if ($label !== null) {
        $width = 0;
        foreach ($first as $key) {
            $width += $columns[$key][0];
        }
        $html .= '<td width="' . $width . '%" align="right" ' . $style . '>' . $label . '</td>';
    }
    foreach ($columns as $key => $column) {
        if ($label !== null && in_array($key, $first)) {
            continue;
        }
        $content = isset($values[$key]) ? $format($key, $values[$key]) : '';
        if ($key == 'closing' && $label === null) {
            $content = '<b>' . $content . '</b>';
        }
        $html .= '<td width="' . $column[0] . '%" align="' . $column[2] . '" ' . $style . '>' . $content . '</td>';
    }

    return $html . '</tr>';
};

$company = get_option('invoice_company_name');
$address = get_option('invoice_company_address');
$city    = get_option('invoice_company_city');

// Titre
$pdf->SetFont($pdf->get_font_name(), 'B', 14);
$pdf->Cell(0, 0, mb_strtoupper(_l('wh_inventory_valuation_report_detailed')), 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetFont($pdf->get_font_name(), '', 9);

$header = '<table cellpadding="2"><tr>
  <td width="50%"><b>' . e($company) . '</b><br>' . e($address) . ($city != '' ? '<br>' . e($city) : '') . '</td>
  <td width="50%" align="right">
    <b>' . _l('wh_report_period') . ' :</b> ' . _d($report_data['from_date']) . ' - ' . _d($report_data['to_date']) . '<br>
    <b>' . _l('warehouse_name') . ' :</b> ' . e($report_data['warehouses']) . '<br>
    ' . _l('wh_report_generated_on', [_dt(date('Y-m-d H:i:s')), e(get_staff_full_name(get_staff_user_id()))]) . '
  </td>
</tr></table>';
$pdf->writeHTML($header, true, false, true, false, '');
$pdf->Ln(2);

$head_style = 'style="background-color:#415164;color:#ffffff;font-weight:bold;"';
$html       = '<table border="1" cellpadding="3" style="font-size:8px;border-color:#cccccc;"><thead><tr>';
foreach ($columns as $column) {
    $html .= '<th width="' . $column[0] . '%" align="center" ' . $head_style . '>' . $column[1] . '</th>';
}
$html .= '</tr></thead><tbody>';

$i = 0;
foreach ($report_data['groups'] as $group) {
    $html .= '<tr nobr="true"><td width="100%" style="background-color:#e8edf3;font-weight:bold;">' . e($group['name']) . ' (' . count($group['items']) . ')</td></tr>';

    foreach ($group['items'] as $row) {
        $i++;
        $row['num'] = $i;
        $html .= $build_row($row);
    }

    $html .= $build_row($group['totals'], 'style="background-color:#f5f7fa;font-weight:bold;"', _l('wh_report_group_total', e($group['name'])));
}

if ($i == 0) {
    $html .= '<tr><td width="100%" align="center">' . _l('wh_report_no_data') . '</td></tr>';
}

$totals = $report_data['totals'];
$html .= $build_row($totals, $head_style, _l('wh_report_totals') . ' (' . $totals['items'] . ')');
$html .= '</tbody></table>';

$pdf->writeHTML($html, true, false, true, false, '');
