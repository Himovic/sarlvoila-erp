<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$currency = $report['currency'];
$money    = function ($value) use ($currency) {
    return e(app_format_money((float) $value, $currency));
};
$is_bl = $filters['document_type'] == 'bl';
$state_labels = [
    'paid'    => '<span class="label label-success">' . _l('voila_state_paid') . '</span>',
    'partial' => '<span class="label label-warning">' . _l('voila_state_partial') . '</span>',
    'unpaid'  => '<span class="label label-danger">' . _l('voila_state_unpaid') . '</span>',
];
?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">
        <div class="tw-flex tw-items-center tw-justify-between tw-mb-3">
          <h4 class="tw-my-0 tw-font-bold tw-text-xl"><?php echo $title; ?></h4>
          <div>
            <a href="<?php echo admin_url('voila_custom/global_state_pdf?' . $query); ?>" class="btn btn-default"><i class="fa-regular fa-file-pdf"></i> <?php echo _l('voila_download_pdf'); ?></a>
            <a href="<?php echo admin_url('voila_custom/global_state_pdf?' . $query . '&output_type=I'); ?>" target="_blank" class="btn btn-default"><i class="fa fa-print"></i> <?php echo _l('print'); ?></a>
            <a href="<?php echo admin_url('voila_custom/global_state_csv?' . $query); ?>" class="btn btn-default"><i class="fa-regular fa-file-excel"></i> <?php echo _l('voila_download_csv'); ?></a>
          </div>
        </div>

        <ul class="nav nav-tabs mbot15">
          <li class="<?php echo !$is_bl ? 'active' : ''; ?>"><a href="<?php echo admin_url('voila_custom/global_state?document_type=invoice'); ?>"><?php echo _l('voila_global_state_invoices'); ?></a></li>
          <li class="<?php echo $is_bl ? 'active' : ''; ?>"><a href="<?php echo admin_url('voila_custom/global_state?document_type=bl'); ?>"><?php echo _l('voila_global_state_bl'); ?></a></li>
        </ul>

        <div class="panel_s">
          <div class="panel-body">
            <form method="get" action="<?php echo admin_url('voila_custom/global_state'); ?>">
              <input type="hidden" name="document_type" value="<?php echo e($filters['document_type']); ?>">
              <div class="row">
                <div class="col-md-2"><?php echo render_date_input('from', 'from_date', _d($filters['from'])); ?></div>
                <div class="col-md-2"><?php echo render_date_input('to', 'to_date', _d($filters['to'])); ?></div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="clientid"><?php echo _l('client'); ?></label>
                    <select name="clientid" id="clientid" class="selectpicker" data-width="100%" data-live-search="true" data-none-selected-text="<?php echo _l('voila_all_clients'); ?>">
                      <option value=""><?php echo _l('voila_all_clients'); ?></option>
                      <?php foreach ($clients as $c) { ?>
                        <option value="<?php echo $c['userid']; ?>" <?php if ($filters['clientid'] == $c['userid']) { echo 'selected'; } ?>><?php echo e($c['company']); ?></option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label for="status"><?php echo _l('invoice_dt_table_heading_status'); ?></label>
                    <select name="status[]" id="status" class="selectpicker" multiple data-width="100%" data-none-selected-text="<?php echo _l('voila_all'); ?>">
                      <?php foreach ($statuses as $status) { if ($status == Invoices_model::STATUS_DRAFT) { continue; } ?>
                        <option value="<?php echo $status; ?>" <?php if (in_array($status, $filters['status'])) { echo 'selected'; } ?>><?php echo format_invoice_status($status, '', false); ?></option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label for="payment_state"><?php echo _l('voila_payment_state'); ?></label>
                    <select name="payment_state" id="payment_state" class="selectpicker" data-width="100%">
                      <option value=""><?php echo _l('voila_all'); ?></option>
                      <option value="paid" <?php if ($filters['payment_state'] == 'paid') { echo 'selected'; } ?>><?php echo _l('voila_state_paid'); ?></option>
                      <option value="partial" <?php if ($filters['payment_state'] == 'partial') { echo 'selected'; } ?>><?php echo _l('voila_state_partial'); ?></option>
                      <option value="unpaid" <?php if ($filters['payment_state'] == 'unpaid') { echo 'selected'; } ?>><?php echo _l('voila_state_unpaid'); ?></option>
                    </select>
                  </div>
                </div>
                <div class="col-md-1">
                  <label>&nbsp;</label>
                  <button type="submit" class="btn btn-primary btn-block"><?php echo _l('filter'); ?></button>
                </div>
              </div>
              <div class="checkbox checkbox-inline checkbox-primary">
                <input type="checkbox" name="include_cancelled" id="include_cancelled" value="1" <?php if ($filters['include_cancelled']) { echo 'checked'; } ?>>
                <label for="include_cancelled"><?php echo _l('voila_include_cancelled'); ?></label>
              </div>
              <input type="hidden" name="show_payments" value="0">
              <div class="checkbox checkbox-inline checkbox-primary">
                <input type="checkbox" name="show_payments" id="show_payments" value="1" <?php if ($filters['show_payments']) { echo 'checked'; } ?>>
                <label for="show_payments"><?php echo _l('voila_show_payment_details'); ?></label>
              </div>
            </form>
          </div>
        </div>

        <?php $t = $report['totals']; ?>
        <div class="row">
          <div class="col-md-3 col-xs-6"><div class="panel_s"><div class="panel-body text-center">
            <p class="text-muted no-mbot"><?php echo $is_bl ? _l('voila_bl_invoices') : _l('invoices'); ?></p><h4 class="bold no-mtop"><?php echo $t['count']; ?></h4>
          </div></div></div>
          <div class="col-md-3 col-xs-6"><div class="panel_s"><div class="panel-body text-center">
            <p class="text-muted no-mbot"><?php echo _l('voila_col_total'); ?></p><h4 class="bold no-mtop"><?php echo $money($t['total']); ?></h4>
          </div></div></div>
          <div class="col-md-3 col-xs-6"><div class="panel_s"><div class="panel-body text-center">
            <p class="text-muted no-mbot"><?php echo _l('voila_col_paid'); ?></p><h4 class="bold no-mtop text-success"><?php echo $money($t['paid'] + $t['credits']); ?></h4>
          </div></div></div>
          <div class="col-md-3 col-xs-6"><div class="panel_s"><div class="panel-body text-center">
            <p class="text-muted no-mbot"><?php echo _l('voila_col_remaining'); ?></p><h4 class="bold no-mtop text-danger"><?php echo $money($t['remaining']); ?></h4>
          </div></div></div>
        </div>

        <div class="panel_s">
          <div class="panel-body">
            <div class="table-responsive">
              <table class="table table-bordered table-condensed voila-global-state">
                <thead>
                  <tr>
                    <th><?php echo _l('voila_col_number'); ?></th>
                    <th><?php echo _l('voila_col_date'); ?></th>
                    <th><?php echo _l('voila_col_duedate'); ?></th>
                    <th><?php echo _l('voila_col_client'); ?></th>
                    <th class="text-right"><?php echo _l('voila_col_subtotal'); ?></th>
                    <th class="text-right"><?php echo _l('voila_col_tax'); ?></th>
                    <th class="text-right"><?php echo _l('voila_col_total'); ?></th>
                    <th class="text-right"><?php echo _l('voila_col_paid'); ?></th>
                    <th class="text-right"><?php echo _l('voila_col_remaining'); ?></th>
                    <th><?php echo _l('voila_col_status'); ?></th>
                    <th><?php echo _l('voila_payment_state'); ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($report['rows']) == 0) { ?>
                    <tr><td colspan="11" class="text-center text-muted"><?php echo _l('voila_no_data'); ?></td></tr>
                  <?php } ?>
                  <?php foreach ($report['rows'] as $row) { ?>
                    <tr>
                      <td><a href="<?php echo admin_url('invoices/list_invoices/' . $row['id'] . ($is_bl ? '?document_type=bl' : '')); ?>" target="_blank" class="bold"><?php echo e($row['formatted_number']); ?></a></td>
                      <td><?php echo e(_d($row['date'])); ?></td>
                      <td><?php echo e(_d($row['duedate'])); ?></td>
                      <td><a href="<?php echo admin_url('clients/client/' . $row['clientid']); ?>"><?php echo e($row['company']); ?></a></td>
                      <td class="text-right"><?php echo $money($row['subtotal']); ?></td>
                      <td class="text-right"><?php echo $money($row['total_tax']); ?></td>
                      <td class="text-right bold"><?php echo $money($row['total']); ?></td>
                      <td class="text-right text-success"><?php echo $money($row['paid'] + $row['credits']); ?></td>
                      <td class="text-right <?php echo $row['remaining'] > 0 ? 'text-danger bold' : ''; ?>"><?php echo $money($row['remaining']); ?></td>
                      <td><?php echo format_invoice_status($row['status']); ?></td>
                      <td><?php echo $state_labels[$row['payment_state']]; ?></td>
                    </tr>
                    <?php if ($filters['show_payments'] && (count($row['payments']) > 0 || $row['credits'] > 0)) { ?>
                      <tr class="active">
                        <td></td>
                        <td colspan="10">
                          <small>
                          <?php foreach ($row['payments'] as $payment) { ?>
                            <span class="mright10"><i class="fa fa-check text-success"></i>
                              <a href="<?php echo admin_url('payments/payment/' . $payment['id']); ?>" target="_blank"><?php echo e(_d($payment['date'])); ?></a>
                              - <?php echo e($payment['paymentmode_name']); ?>
                              <?php if (!empty($payment['transactionid'])) { ?>(<?php echo e($payment['transactionid']); ?>)<?php } ?>
                              : <b><?php echo $money($payment['amount']); ?></b>
                            </span>
                          <?php } ?>
                          <?php if ($row['credits'] > 0) { ?>
                            <span class="mright10"><i class="fa fa-file-text-o"></i> <?php echo _l('voila_col_credits'); ?> : <b><?php echo $money($row['credits']); ?></b></span>
                          <?php } ?>
                          </small>
                        </td>
                      </tr>
                    <?php } ?>
                  <?php } ?>
                </tbody>
                <tfoot>
                  <tr class="bold" style="background:#f5f7fa;">
                    <td colspan="4" class="text-right"><?php echo _l('voila_total'); ?> (<?php echo $t['count']; ?>)</td>
                    <td class="text-right"><?php echo $money($t['subtotal']); ?></td>
                    <td class="text-right"><?php echo $money($t['total_tax']); ?></td>
                    <td class="text-right"><?php echo $money($t['total']); ?></td>
                    <td class="text-right"><?php echo $money($t['paid'] + $t['credits']); ?></td>
                    <td class="text-right"><?php echo $money($t['remaining']); ?></td>
                    <td colspan="2"></td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>

        <?php if (count($report['by_client']) > 0) { ?>
        <div class="panel_s">
          <div class="panel-body">
            <h4 class="bold"><?php echo _l('voila_summary_by_client'); ?></h4>
            <table class="table table-bordered table-condensed">
              <thead>
                <tr>
                  <th><?php echo _l('voila_col_client'); ?></th>
                  <th class="text-right"><?php echo $is_bl ? _l('voila_bl_invoices') : _l('invoices'); ?></th>
                  <th class="text-right"><?php echo _l('voila_col_total'); ?></th>
                  <th class="text-right"><?php echo _l('voila_col_paid'); ?></th>
                  <th class="text-right"><?php echo _l('voila_col_remaining'); ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($report['by_client'] as $client_row) { ?>
                  <tr>
                    <td><?php echo e($client_row['company']); ?></td>
                    <td class="text-right"><?php echo $client_row['count']; ?></td>
                    <td class="text-right"><?php echo $money($client_row['total']); ?></td>
                    <td class="text-right"><?php echo $money($client_row['paid']); ?></td>
                    <td class="text-right <?php echo $client_row['remaining'] > 0 ? 'text-danger' : ''; ?>"><?php echo $money($client_row['remaining']); ?></td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php } ?>

        <?php if (!$is_bl && count($opening_balances) > 0) { ?>
        <div class="panel_s">
          <div class="panel-body">
            <h4 class="bold"><?php echo _l('voila_opening_balances'); ?></h4>
            <table class="table table-bordered table-condensed">
              <thead>
                <tr>
                  <th><?php echo _l('voila_col_client'); ?></th>
                  <th><?php echo _l('voila_opening_balance_date'); ?></th>
                  <th class="text-right"><?php echo _l('voila_opening_balance_amount'); ?></th>
                  <th class="text-right"><?php echo _l('voila_opening_balance_paid'); ?></th>
                  <th class="text-right"><?php echo _l('voila_opening_balance_remaining'); ?></th>
                </tr>
              </thead>
              <tbody>
                <?php $ob = ['amount' => 0, 'paid' => 0, 'remaining' => 0]; ?>
                <?php foreach ($opening_balances as $balance) { $ob['amount'] += $balance['opening_balance']; $ob['paid'] += $balance['paid']; $ob['remaining'] += $balance['remaining']; ?>
                  <tr>
                    <td><a href="<?php echo admin_url('clients/client/' . $balance['userid'] . '?group=voila_opening_balance'); ?>"><?php echo e($balance['company']); ?></a></td>
                    <td><?php echo e(_d($balance['opening_balance_date'])); ?></td>
                    <td class="text-right"><?php echo $money($balance['opening_balance']); ?></td>
                    <td class="text-right"><?php echo $money($balance['paid']); ?></td>
                    <td class="text-right <?php echo $balance['remaining'] > 0 ? 'text-danger' : ''; ?>"><?php echo $money($balance['remaining']); ?></td>
                  </tr>
                <?php } ?>
              </tbody>
              <tfoot>
                <tr class="bold">
                  <td colspan="2" class="text-right"><?php echo _l('voila_total'); ?></td>
                  <td class="text-right"><?php echo $money($ob['amount']); ?></td>
                  <td class="text-right"><?php echo $money($ob['paid']); ?></td>
                  <td class="text-right"><?php echo $money($ob['remaining']); ?></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
        <?php } ?>
      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
</body>
</html>
