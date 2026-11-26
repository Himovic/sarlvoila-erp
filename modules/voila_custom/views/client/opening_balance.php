<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php if (isset($client)) { ?>
<?php
$CI = &get_instance();
$CI->load->model('voila_custom/voila_custom_model');
$CI->load->model('payment_modes_model');

$balance       = voila_client_opening_balance($client->userid);
$payments      = $CI->voila_custom_model->get_opening_balance_payments($client->userid);
$payment_modes = $CI->payment_modes_model->get('', ['expenses_only !=' => 1]);
$currency      = get_base_currency();
$can_edit      = voila_can_edit_opening_balance();
$locked        = $balance['paid'] > 0 && !is_admin();
?>
<h4 class="customer-profile-group-heading"><?php echo _l('voila_opening_balance'); ?></h4>
<p class="text-muted"><?php echo _l('voila_opening_balance_help'); ?></p>

<div class="row">
  <div class="col-md-4">
    <div class="panel_s"><div class="panel-body text-center">
      <p class="text-muted no-mbot"><?php echo _l('voila_opening_balance_amount'); ?></p>
      <h3 class="bold no-mtop"><?php echo app_format_money($balance['amount'], $currency); ?></h3>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="panel_s"><div class="panel-body text-center">
      <p class="text-muted no-mbot"><?php echo _l('voila_opening_balance_paid'); ?></p>
      <h3 class="bold no-mtop text-success"><?php echo app_format_money($balance['paid'], $currency); ?></h3>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="panel_s"><div class="panel-body text-center">
      <p class="text-muted no-mbot"><?php echo _l('voila_opening_balance_remaining'); ?></p>
      <h3 class="bold no-mtop <?php echo $balance['remaining'] > 0 ? 'text-danger' : 'text-success'; ?>"><?php echo app_format_money($balance['remaining'], $currency); ?></h3>
      <?php if ($balance['amount'] > 0 && $balance['remaining'] <= 0) { ?>
        <span class="label label-success"><?php echo _l('voila_opening_balance_settled'); ?></span>
      <?php } ?>
    </div></div>
  </div>
</div>

<?php if ($can_edit) { ?>
<div class="row">
  <div class="col-md-6">
    <h4 class="bold"><?php echo _l('voila_opening_balance_define'); ?></h4>
    <?php echo form_open(admin_url('voila_custom/save_opening_balance/' . $client->userid)); ?>
      <?php
      $attrs = ['min' => 0, 'step' => 'any'];
      if ($locked) {
          $attrs['disabled'] = true;
      }
      echo render_input('opening_balance', 'voila_opening_balance_amount', $balance['amount'] > 0 ? $balance['amount'] : '', 'number', $attrs);
      echo render_date_input('opening_balance_date', 'voila_opening_balance_date', _d($balance['date']), $locked ? ['disabled' => true] : []);
      echo render_textarea('opening_balance_note', 'voila_note', $balance['note'], $locked ? ['disabled' => true, 'rows' => 3] : ['rows' => 3]);
      ?>
      <?php if ($locked) { ?>
        <p class="text-warning"><i class="fa fa-lock"></i> <?php echo _l('voila_opening_balance_locked'); ?></p>
      <?php } else { ?>
        <button type="submit" class="btn btn-primary"><?php echo _l('submit'); ?></button>
      <?php } ?>
    <?php echo form_close(); ?>
  </div>

  <div class="col-md-6">
    <h4 class="bold"><?php echo _l('voila_opening_balance_record_payment'); ?></h4>
    <?php if ($balance['remaining'] > 0) { ?>
      <?php echo form_open(admin_url('voila_custom/add_opening_balance_payment/' . $client->userid)); ?>
        <?php echo render_input('amount', 'payment_edit_amount_received', $balance['remaining'], 'number', ['min' => 0.01, 'max' => $balance['remaining'], 'step' => 'any']); ?>
        <?php echo render_date_input('date', 'payment_edit_date', _d(date('Y-m-d'))); ?>
        <div class="form-group">
          <label for="paymentmode" class="control-label"><?php echo _l('payment_mode'); ?></label>
          <select class="selectpicker" name="paymentmode" data-width="100%" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
            <option value=""></option>
            <?php foreach ($payment_modes as $mode) { ?>
              <option value="<?php echo $mode['id']; ?>"><?php echo html_escape($mode['name']); ?></option>
            <?php } ?>
          </select>
        </div>
        <?php echo render_input('transactionid', 'payment_transaction_id'); ?>
        <?php echo render_textarea('note', 'voila_note', '', ['rows' => 2]); ?>
        <button type="submit" class="btn btn-success"><?php echo _l('voila_opening_balance_record_payment'); ?></button>
      <?php echo form_close(); ?>
    <?php } else { ?>
      <p class="text-muted"><?php echo $balance['amount'] > 0 ? _l('voila_opening_balance_settled_help') : _l('voila_opening_balance_none'); ?></p>
    <?php } ?>
  </div>
</div>
<?php } ?>

<h4 class="bold mtop25"><?php echo _l('voila_opening_balance_payments'); ?></h4>
<table class="table table-striped">
  <thead>
    <tr>
      <th><?php echo _l('payment_edit_date'); ?></th>
      <th><?php echo _l('payment_mode'); ?></th>
      <th><?php echo _l('payment_transaction_id'); ?></th>
      <th><?php echo _l('voila_note'); ?></th>
      <th class="text-right"><?php echo _l('payment_edit_amount_received'); ?></th>
      <th class="text-right"><?php echo _l('voila_opening_balance_remaining_after'); ?></th>
      <th><?php echo _l('voila_added_by'); ?></th>
      <?php if ($can_edit) { ?><th></th><?php } ?>
    </tr>
  </thead>
  <tbody>
    <?php $running = $balance['amount']; ?>
    <?php if (count($payments) == 0) { ?>
      <tr><td colspan="8" class="text-center text-muted"><?php echo _l('no_payments_found'); ?></td></tr>
    <?php } ?>
    <?php foreach ($payments as $payment) { $running -= (float) $payment['amount']; ?>
      <tr>
        <td><?php echo _d($payment['date']); ?></td>
        <td><?php echo html_escape($payment['paymentmode_name']); ?></td>
        <td><?php echo html_escape($payment['transactionid']); ?></td>
        <td><?php echo html_escape($payment['note']); ?></td>
        <td class="text-right"><?php echo app_format_money($payment['amount'], $currency); ?></td>
        <td class="text-right"><?php echo app_format_money(max(0, $running), $currency); ?></td>
        <td><?php echo html_escape(get_staff_full_name($payment['addedfrom'])); ?></td>
        <?php if ($can_edit) { ?>
          <td class="text-right"><a href="<?php echo admin_url('voila_custom/delete_opening_balance_payment/' . $payment['id']); ?>" class="text-danger _delete"><i class="fa fa-trash"></i></a></td>
        <?php } ?>
      </tr>
    <?php } ?>
  </tbody>
</table>
<?php } ?>
