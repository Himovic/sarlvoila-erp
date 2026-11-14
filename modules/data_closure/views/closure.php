<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper"><div class="content"><div class="row"><div class="col-md-8"><div class="panel_s"><div class="panel-body">
<?php echo form_open(admin_url('data_closure/closure' . ($closure ? '/' . $closure->id : ''))); ?>
<?php echo render_input('name', 'name', $closure->name ?? ''); ?>
<?php echo render_select('closure_type', array_map(function ($key, $label) { return ['id' => $key, 'name' => $label]; }, array_keys($types), $types), ['id', 'name'], 'type', $closure->closure_type ?? 'period'); ?>
<div class="row"><div class="col-md-6"><?php echo render_date_input('date_from', 'data_closure_date_from', $closure->date_from ?? ''); ?></div><div class="col-md-6"><?php echo render_date_input('date_to', 'data_closure_date_to', $closure->date_to ?? ''); ?></div></div>
<?php echo render_input('rel_id', 'data_closure_record_id', $closure->rel_id ?? '', 'number'); ?>
<div class="row"><div class="col-md-6"><?php echo render_datetime_input('start_at', 'data_closure_start_at', $closure->start_at ?? date('Y-m-d H:i:s')); ?></div><div class="col-md-6"><?php echo render_datetime_input('end_at', 'data_closure_end_at', $closure->end_at ?? date('Y-m-d H:i:s', strtotime('+1 day'))); ?></div></div>
<?php echo render_textarea('reason', 'data_closure_reason', $closure->reason ?? ''); ?>
<div class="checkbox checkbox-primary"><input type="checkbox" name="active" id="active" <?php echo !$closure || $closure->active ? 'checked' : ''; ?>><label for="active"><?php echo _l('data_closure_active'); ?></label></div>
<button type="submit" class="btn btn-primary"><?php echo _l('submit'); ?></button>
<?php echo form_close(); ?>
</div></div></div></div></div></div>
<?php init_tail(); ?>
