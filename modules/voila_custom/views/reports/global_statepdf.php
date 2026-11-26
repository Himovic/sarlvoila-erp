<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Variables : $pdf, $report
 */
$currency = $report['currency'];
$money    = function ($value) use ($currency) {
    return e(app_format_money((float) $value, $currency));
};
$filters   = $report['filters'];
$show_pays = !empty($filters['show_payments']);

$pdf->SetFont($pdf->get_font_name(), 'B', 14);
$pdf->Cell(0, 0, mb_strtoupper($report['title']), 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetFont($pdf->get_font_name(), '', 9);

$client_label = _l('voila_all_clients');
if (!empty($filters['clientid'])) {
    $client_label = get_company_name($filters['clientid']);
}

$header = '<table cellpadding="2"><tr>
  <td width="50%"><b>' . e(get_option('invoice_company_name')) . '</b><br>' . e(get_option('invoice_company_address')) . '</td>
  <td width="50%" align="right">
    <b>' . _l('voila_period') . ' :</b> ' . _d($filters['from']) . ' - ' . _d($filters['to']) . '<br>
    <b>' . _l('client') . ' :</b> ' . e($client_label) . '<br>
    ' . _l('voila_generated_on', [_dt(date('Y-m-d H:i:s')), e(get_staff_full_name(get_staff_user_id()))]) . '
  </td>
</tr></table>';
$pdf->writeHTML($header, true, false, true, false, '');
$pdf->Ln(2);

$w  = [12, 8, 8, 20, 9, 8, 9, 9, 9, 8];
$th = 'style="background-color:#415164;color:#ffffff;font-weight:bold;"';

$html = '<table border="1" cellpadding="3" style="font-size:8px;border-color:#cccccc;"><thead><tr>
<th width="' . $w[0] . '%" ' . $th . '>' . _l('voila_col_number') . '</th>
<th width="' . $w[1] . '%" ' . $th . '>' . _l('voila_col_date') . '</th>
<th width="' . $w[2] . '%" ' . $th . '>' . _l('voila_col_duedate') . '</th>
<th width="' . $w[3] . '%" ' . $th . '>' . _l('voila_col_client') . '</th>
<th width="' . $w[4] . '%" ' . $th . ' align="right">' . _l('voila_col_subtotal') . '</th>
<th width="' . $w[5] . '%" ' . $th . ' align="right">' . _l('voila_col_tax') . '</th>
<th width="' . $w[6] . '%" ' . $th . ' align="right">' . _l('voila_col_total') . '</th>
<th width="' . $w[7] . '%" ' . $th . ' align="right">' . _l('voila_col_paid') . '</th>
<th width="' . $w[8] . '%" ' . $th . ' align="right">' . _l('voila_col_remaining') . '</th>
<th width="' . $w[9] . '%" ' . $th . '>' . _l('voila_payment_state') . '</th>
</tr></thead><tbody>';

$states = ['paid' => _l('voila_state_paid'), 'partial' => _l('voila_state_partial'), 'unpaid' => _l('voila_state_unpaid')];

foreach ($report['rows'] as $row) {
    $html .= '<tr nobr="true">
<td width="' . $w[0] . '%"><b>' . e($row['formatted_number']) . '</b></td>
<td width="' . $w[1] . '%">' . e(_d($row['date'])) . '</td>
<td width="' . $w[2] . '%">' . e(_d($row['duedate'])) . '</td>
<td width="' . $w[3] . '%">' . e($row['company']) . '</td>
<td width="' . $w[4] . '%" align="right">' . $money($row['subtotal']) . '</td>
<td width="' . $w[5] . '%" align="right">' . $money($row['total_tax']) . '</td>
<td width="' . $w[6] . '%" align="right"><b>' . $money($row['total']) . '</b></td>
<td width="' . $w[7] . '%" align="right">' . $money($row['paid'] + $row['credits']) . '</td>
<td width="' . $w[8] . '%" align="right">' . $money($row['remaining']) . '</td>
<td width="' . $w[9] . '%">' . $states[$row['payment_state']] . '</td>
</tr>';

    if ($show_pays && (count($row['payments']) > 0 || $row['credits'] > 0)) {
        $details = [];
        foreach ($row['payments'] as $payment) {
            $details[] = e(_d($payment['date'])) . ' - ' . e($payment['paymentmode_name']) . (!empty($payment['transactionid']) ? ' (' . e($payment['transactionid']) . ')' : '') . ' : <b>' . $money($payment['amount']) . '</b>';
        }
        if ($row['credits'] > 0) {
            $details[] = _l('voila_col_credits') . ' : <b>' . $money($row['credits']) . '</b>';
        }
        $html .= '<tr nobr="true"><td width="' . $w[0] . '%"></td><td width="' . (100 - $w[0]) . '%" style="color:#555555;background-color:#f9f9f9;">' . _l('voila_col_payments') . ' : ' . implode(' &nbsp;|&nbsp; ', $details) . '</td></tr>';
    }
}

if (count($report['rows']) == 0) {
    $html .= '<tr><td width="100%" align="center">' . _l('voila_no_data') . '</td></tr>';
}

$t     = $report['totals'];
$style = 'style="background-color:#415164;color:#ffffff;font-weight:bold;"';
$html .= '<tr nobr="true">
<td width="' . ($w[0] + $w[1] + $w[2] + $w[3]) . '%" align="right" ' . $style . '>' . _l('voila_total') . ' (' . $t['count'] . ')</td>
<td width="' . $w[4] . '%" align="right" ' . $style . '>' . $money($t['subtotal']) . '</td>
<td width="' . $w[5] . '%" align="right" ' . $style . '>' . $money($t['total_tax']) . '</td>
<td width="' . $w[6] . '%" align="right" ' . $style . '>' . $money($t['total']) . '</td>
<td width="' . $w[7] . '%" align="right" ' . $style . '>' . $money($t['paid'] + $t['credits']) . '</td>
<td width="' . $w[8] . '%" align="right" ' . $style . '>' . $money($t['remaining']) . '</td>
<td width="' . $w[9] . '%" ' . $style . '></td>
</tr></tbody></table>';

$pdf->writeHTML($html, true, false, true, false, '');

// Synthèse par client
if (count($report['by_client']) > 0) {
    $pdf->Ln(4);
    $html = '<h4>' . _l('voila_summary_by_client') . '</h4><table border="1" cellpadding="3" style="font-size:8px;border-color:#cccccc;"><thead><tr>
<th width="40%" ' . $th . '>' . _l('voila_col_client') . '</th>
<th width="12%" ' . $th . ' align="right">' . _l('voila_col_count') . '</th>
<th width="16%" ' . $th . ' align="right">' . _l('voila_col_total') . '</th>
<th width="16%" ' . $th . ' align="right">' . _l('voila_col_paid') . '</th>
<th width="16%" ' . $th . ' align="right">' . _l('voila_col_remaining') . '</th>
</tr></thead><tbody>';
    foreach ($report['by_client'] as $client_row) {
        $html .= '<tr nobr="true"><td width="40%">' . e($client_row['company']) . '</td><td width="12%" align="right">' . $client_row['count'] . '</td><td width="16%" align="right">' . $money($client_row['total']) . '</td><td width="16%" align="right">' . $money($client_row['paid']) . '</td><td width="16%" align="right">' . $money($client_row['remaining']) . '</td></tr>';
    }
    $html .= '</tbody></table>';
    $pdf->writeHTML($html, true, false, true, false, '');
}

// Soldes initiaux
if (!empty($report['opening_balances'])) {
    $pdf->Ln(4);
    $html = '<h4>' . _l('voila_opening_balances') . '</h4><table border="1" cellpadding="3" style="font-size:8px;border-color:#cccccc;"><thead><tr>
<th width="40%" ' . $th . '>' . _l('voila_col_client') . '</th>
<th width="12%" ' . $th . '>' . _l('voila_opening_balance_date') . '</th>
<th width="16%" ' . $th . ' align="right">' . _l('voila_opening_balance_amount') . '</th>
<th width="16%" ' . $th . ' align="right">' . _l('voila_opening_balance_paid') . '</th>
<th width="16%" ' . $th . ' align="right">' . _l('voila_opening_balance_remaining') . '</th>
</tr></thead><tbody>';
    foreach ($report['opening_balances'] as $balance) {
        $html .= '<tr nobr="true"><td width="40%">' . e($balance['company']) . '</td><td width="12%">' . e(_d($balance['opening_balance_date'])) . '</td><td width="16%" align="right">' . $money($balance['opening_balance']) . '</td><td width="16%" align="right">' . $money($balance['paid']) . '</td><td width="16%" align="right">' . $money($balance['remaining']) . '</td></tr>';
    }
    $html .= '</tbody></table>';
    $pdf->writeHTML($html, true, false, true, false, '');
}
