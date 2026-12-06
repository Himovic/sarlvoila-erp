<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$is_export = $type == WH_PROD_EXPORT;
$status    = wh_prod_status($document);
$steps     = ['draft' => _l('wh_wf_status_draft'), 'confirmed' => _l('wh_wf_status_confirmed'), 'validated' => _l('wh_wf_status_validated')];
$reached   = ['draft' => 1, 'confirmed' => 2, 'validated' => 3][$status];
$base      = 'warehouse/production/';
?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">
        <div class="panel_s">
          <div class="panel-body">
            <div class="wh-prod-top">
              <div class="wh-prod-title">
                <span class="wh-prod-badge <?php echo $is_export ? 'is-export' : 'is-reception'; ?>"><i class="fa <?php echo $is_export ? 'fa-sign-out' : 'fa-sign-in'; ?>"></i></span>
                <div>
                  <h4 class="no-margin font-bold"><?php echo html_escape($document->code); ?> <?php echo wh_prod_status_html($document); ?></h4>
                  <p class="text-muted no-mbot"><?php echo $is_export ? _l('wh_prod_export_short') : _l('wh_prod_reception_short'); ?> · <?php echo $is_export ? _l('wh_prod_export_flow') : _l('wh_prod_reception_flow'); ?></p>
                </div>
              </div>
              <div class="wh-prod-actions">
                <a href="<?php echo admin_url($base . 'pdf/' . $type . '/' . $document->id . '?output_type=I'); ?>" target="_blank" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> PDF</a>
                <?php if ($status == 'draft' && (has_permission('warehouse', '', 'edit') || has_permission('warehouse', '', 'create') || is_admin())) { ?>
                  <a href="<?php echo admin_url($base . 'form/' . $type . '/' . $document->id); ?>" class="btn btn-default"><i class="fa fa-pencil"></i> <?php echo _l('edit'); ?></a>
                <?php } ?>
                <?php if ($status == 'draft' && wh_delivery_can('confirm')) { ?>
                  <a href="<?php echo admin_url($base . 'confirm/' . $type . '/' . $document->id); ?>" class="btn btn-info _delete"><i class="fa fa-check"></i> <?php echo _l('wh_wf_action_confirm'); ?></a>
                <?php } ?>
                <?php if ($status == 'confirmed' && (wh_delivery_can('confirm') || wh_delivery_can('validate'))) { ?>
                  <a href="<?php echo admin_url($base . 'unconfirm/' . $type . '/' . $document->id); ?>" class="btn btn-default _delete"><i class="fa fa-undo"></i> <?php echo _l('wh_wf_action_unconfirm'); ?></a>
                <?php } ?>
                <?php if ($status == 'confirmed' && wh_delivery_can('validate')) { ?>
                  <a href="<?php echo admin_url($base . 'validate/' . $type . '/' . $document->id); ?>" class="btn btn-success _delete"><i class="fa fa-check-circle"></i> <?php echo _l('wh_wf_action_validate'); ?></a>
                <?php } ?>
                <?php if ($status != 'validated' && (has_permission('warehouse', '', 'delete') || is_admin())) { ?>
                  <a href="<?php echo admin_url($base . 'delete/' . $type . '/' . $document->id); ?>" class="btn btn-danger _delete"><i class="fa fa-trash"></i></a>
                <?php } ?>
              </div>
            </div>

            <div class="wh-prod-steps">
              <?php $i = 0; foreach ($steps as $key => $label) { $i++; ?>
                <div class="wh-prod-step <?php echo $i <= $reached ? 'is-done' : ''; ?> <?php echo $i == $reached ? 'is-current' : ''; ?>">
                  <span class="wh-prod-step-dot"><?php echo $i; ?></span>
                  <span><?php echo $label; ?></span>
                </div>
              <?php } ?>
            </div>
            <p class="text-muted">
              <?php if ($status == 'draft') { echo _l('wh_prod_help_draft'); } elseif ($status == 'confirmed') { echo $is_export ? _l('wh_prod_help_confirmed_export') : _l('wh_prod_help_confirmed_reception'); } else { echo _l('wh_prod_help_validated'); } ?>
            </p>

            <?php if (count($pending_operations) > 0) { ?>
              <div class="alert alert-warning">
                <strong><i class="fa fa-exclamation-triangle"></i> <?php echo _l('wh_pending_title'); ?></strong><br>
                <?php echo _l('wh_pending_on_view'); ?>
                <ul class="mtop5" style="max-height:180px;overflow-y:auto;">
                  <?php foreach ($pending_operations as $op) { ?>
                    <li><a href="<?php echo $op['link']; ?>" target="_blank"><strong><?php echo html_escape($op['code']); ?></strong></a> (<?php echo html_escape($op['type']); ?>, <?php echo $op['date']; ?>) <?php echo $op['status_html']; ?> — <?php echo html_escape(implode(', ', $op['items'])); ?></li>
                  <?php } ?>
                </ul>
              </div>
            <?php } ?>

            <div class="row wh-prod-info">
              <div class="col-md-3 col-sm-6"><span><?php echo _l('day_vouchers'); ?></span><strong><?php echo _d($document->date_add); ?></strong></div>
              <div class="col-md-3 col-sm-6"><span><?php echo $is_export ? _l('wh_prod_destination') : _l('wh_prod_origin'); ?></span><strong><?php echo html_escape($document->department_name); ?></strong></div>
              <div class="col-md-3 col-sm-6"><span><?php echo _l('wh_prod_responsible'); ?></span><strong><?php echo $document->responsible_id ? html_escape(get_staff_full_name($document->responsible_id)) : '-'; ?></strong></div>
              <div class="col-md-3 col-sm-6"><span><?php echo _l('wh_prod_col_warehouse'); ?></span><strong><?php echo html_escape(wh_default_warehouse_name()); ?></strong></div>
            </div>
            <?php if ($document->wf_confirmed_by || $document->wf_validated_by) { ?>
              <p class="text-muted small">
                <?php if ($document->wf_confirmed_by) { echo _l('wh_wf_confirmed_by_on', [get_staff_full_name($document->wf_confirmed_by), _dt($document->wf_confirmed_at)]); } ?>
                <?php if ($document->wf_validated_by) { echo ' · ' . _l('wh_wf_validated_by_on', [get_staff_full_name($document->wf_validated_by), _dt($document->wf_validated_at)]); } ?>
              </p>
            <?php } ?>
            <?php if ($document->description != '') { ?>
              <p><strong><?php echo _l('wh_prod_col_note'); ?> :</strong> <?php echo nl2br(html_escape($document->description)); ?></p>
            <?php } ?>

            <div class="table-responsive mtop15">
              <table class="table table-striped wh-prod-view-lines">
                <thead>
                  <tr>
                    <th>#</th>
                    <th><?php echo _l('wh_prod_col_code'); ?></th>
                    <th><?php echo _l('wh_prod_col_item'); ?></th>
                    <th class="text-right"><?php echo _l('wh_prod_col_quantity'); ?></th>
                    <th><?php echo _l('wh_prod_col_unit'); ?></th>
                    <?php if ($is_export && $status != 'validated') { ?><th class="text-right"><?php echo _l('wh_prod_available'); ?></th><?php } ?>
                    <th><?php echo _l('wh_prod_col_note'); ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php $n = 0; $total = 0; foreach ($document->items as $line) { $n++; $total += (float) $line['quantities']; ?>
                    <tr>
                      <td><?php echo $n; ?></td>
                      <td><?php echo html_escape($line['item_code']); ?></td>
                      <td><?php echo html_escape($line['item_name'] != '' ? $line['item_name'] : $line['commodity_name']); ?></td>
                      <td class="text-right bold"><?php echo app_format_number((float) $line['quantities']); ?></td>
                      <td><?php echo html_escape($line['unit_name']); ?></td>
                      <?php if ($is_export && $status != 'validated') { ?>
                        <td class="text-right <?php echo (float) $line['available_now'] < (float) $line['quantities'] ? 'text-danger bold' : ''; ?>"><?php echo app_format_number((float) $line['available_now']); ?></td>
                      <?php } ?>
                      <td><?php echo html_escape($line['note']); ?></td>
                    </tr>
                  <?php } ?>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="3" class="text-right bold"><?php echo _l('wh_prod_total_quantity'); ?></td>
                    <td class="text-right bold"><?php echo app_format_number($total); ?></td>
                    <td colspan="<?php echo $is_export && $status != 'validated' ? 3 : 2; ?>"></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <?php if (count($activity_log) > 0) { ?>
              <h5 class="bold mtop25"><?php echo _l('wh_prod_history'); ?></h5>
              <ul class="wh-prod-log">
                <?php foreach ($activity_log as $log) { ?>
                  <li><span class="text-muted"><?php echo _dt($log['date']); ?></span> — <?php echo html_escape($log['full_name']); ?> : <?php echo html_escape(_l($log['description'])); ?></li>
                <?php } ?>
              </ul>
            <?php } ?>
          </div>
          <div class="panel-footer">
            <a href="<?php echo admin_url($base . ($is_export ? 'exports' : 'receptions')); ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> <?php echo $is_export ? _l('wh_prod_exports') : _l('wh_prod_receptions'); ?></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
<style>
  .wh-prod-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
  .wh-prod-title { display: flex; align-items: center; gap: 14px; }
  .wh-prod-title .label { font-size: 12px; vertical-align: middle; margin-left: 6px; }
  .wh-prod-badge { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; color: #fff; }
  .wh-prod-badge.is-export { background: #E02525; }
  .wh-prod-badge.is-reception { background: #16a34a; }
  .wh-prod-actions .btn { margin-left: 4px; }
  .wh-prod-steps { display: flex; gap: 0; margin: 22px 0 10px; }
  .wh-prod-step { flex: 1; display: flex; align-items: center; gap: 8px; color: #94a3b8; font-weight: 600; position: relative; }
  .wh-prod-step:not(:last-child)::after { content: ''; flex: 1; height: 2px; background: #e2e8f0; margin: 0 10px; }
  .wh-prod-step.is-done { color: #0f172a; }
  .wh-prod-step.is-done:not(:last-child)::after { background: #16a34a; }
  .wh-prod-step-dot { width: 28px; height: 28px; border-radius: 50%; background: #e2e8f0; color: #64748b; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; }
  .wh-prod-step.is-done .wh-prod-step-dot { background: #16a34a; color: #fff; }
  .wh-prod-step.is-current .wh-prod-step-dot { box-shadow: 0 0 0 4px rgba(22, 163, 74, .2); }
  .wh-prod-info { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 0; margin: 10px 0 8px; }
  .wh-prod-info span { display: block; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: .03em; }
  .wh-prod-info strong { font-size: 15px; }
  .wh-prod-log { list-style: none; padding-left: 0; }
  .wh-prod-log li { padding: 4px 0; border-bottom: 1px dashed #e2e8f0; }
</style>
</body>
</html>
