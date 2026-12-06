<?php defined('BASEPATH') or exit('No direct script access allowed');

$is_export = $type == WH_PROD_EXPORT;
$color     = $is_export ? WH_PDF_PRIMARY : '#15803D';

$party  = '<b>' . html_escape($document->department_name) . '</b><br />';
$party .= _l('wh_prod_responsible') . ' : ' . ($document->responsible_id ? html_escape(get_staff_full_name($document->responsible_id)) : '-');

$extra  = ($is_export ? _l('wh_prod_from_warehouse') : _l('wh_prod_to_warehouse')) . ' : <b>' . html_escape(wh_default_warehouse_name()) . '</b><br />';
$extra .= _l('wh_prod_lines') . ' : ' . count($document->items);
if ($document->description != '') {
    $extra .= '<br />' . _l('wh_prod_col_note') . ' : ' . nl2br(html_escape($document->description));
}

echo wh_voila_pdf_header([
    'title'       => $is_export ? _l('wh_prod_export_pdf_title') : _l('wh_prod_reception_pdf_title'),
    'number'      => $document->code,
    'color'       => $color,
    'meta'        => [
        _l('day_vouchers')  => _d($document->date_add),
        _l('wh_wf_status')  => wh_voila_pdf_status_label($document),
        _l('wh_prod_col_warehouse') => html_escape(wh_default_warehouse_name()),
    ],
    'party_label' => $is_export ? _l('wh_prod_destination') : _l('wh_prod_origin'),
    'party_html'  => $party,
    'extra_label' => _l('wh_prod_movement'),
    'extra_html'  => $extra,
]);
?>
<table width="100%" cellpadding="6" cellspacing="0" border="0">
  <thead>
    <tr>
      <th style="width:6%;<?php echo wh_voila_pdf_th_style('center'); ?>">#</th>
      <th style="width:16%;<?php echo wh_voila_pdf_th_style(); ?>"><?php echo _l('wh_prod_col_code'); ?></th>
      <th style="width:40%;<?php echo wh_voila_pdf_th_style(); ?>"><?php echo _l('wh_prod_col_item'); ?></th>
      <th style="width:14%;<?php echo wh_voila_pdf_th_style('right'); ?>"><?php echo _l('wh_prod_col_quantity'); ?></th>
      <th style="width:9%;<?php echo wh_voila_pdf_th_style(); ?>"><?php echo _l('wh_prod_col_unit'); ?></th>
      <th style="width:15%;<?php echo wh_voila_pdf_th_style(); ?>"><?php echo _l('wh_prod_col_note'); ?></th>
    </tr>
  </thead>
  <tbody>
    <?php $n = 0; $total = 0; foreach ($document->items as $line) { $n++; $total += (float) $line['quantities']; $bg = $n % 2 == 0 ? WH_PDF_SOFT : '#FFFFFF'; ?>
      <tr>
        <td align="center" bgcolor="<?php echo $bg; ?>" style="width:6%;font-size:9pt;border-bottom:1px solid #E5E7EB;"><?php echo $n; ?></td>
        <td bgcolor="<?php echo $bg; ?>" style="width:16%;font-size:9pt;border-bottom:1px solid #E5E7EB;"><?php echo html_escape($line['item_code']); ?></td>
        <td bgcolor="<?php echo $bg; ?>" style="width:40%;font-size:9pt;border-bottom:1px solid #E5E7EB;"><b><?php echo html_escape($line['item_name'] != '' ? $line['item_name'] : $line['commodity_name']); ?></b></td>
        <td align="right" bgcolor="<?php echo $bg; ?>" style="width:14%;font-size:9.5pt;border-bottom:1px solid #E5E7EB;"><b><?php echo app_format_number((float) $line['quantities']); ?></b></td>
        <td bgcolor="<?php echo $bg; ?>" style="width:9%;font-size:9pt;border-bottom:1px solid #E5E7EB;"><?php echo html_escape($line['unit_name']); ?></td>
        <td bgcolor="<?php echo $bg; ?>" style="width:15%;font-size:8pt;border-bottom:1px solid #E5E7EB;"><?php echo html_escape($line['note']); ?></td>
      </tr>
    <?php } ?>
    <tr>
      <td colspan="3" align="right" style="width:62%;font-size:9pt;font-weight:bold;"><?php echo _l('wh_prod_total_quantity'); ?></td>
      <td align="right" style="width:14%;font-size:10pt;font-weight:bold;color:<?php echo $color; ?>;"><?php echo app_format_number($total); ?></td>
      <td colspan="2" style="width:24%;"></td>
    </tr>
  </tbody>
</table>
<?php
echo wh_voila_pdf_signatures($is_export
    ? [_l('wh_prod_sign_storekeeper'), _l('wh_prod_sign_production'), _l('wh_prod_sign_visa')]
    : [_l('wh_prod_sign_production'), _l('wh_prod_sign_storekeeper'), _l('wh_prod_sign_visa')]);
