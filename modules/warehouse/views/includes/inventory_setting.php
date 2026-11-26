<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php echo form_open_multipart(admin_url('warehouse/inventory_setting'),array('class'=>'inventory_setting','autocomplete'=>'off')); ?>

<div class="row">
	<div class="col-md-12">
      <h5 class="no-margin font-bold h5-color"><?php echo _l('inventory_received_note') ?></h5>
      <hr class="hr-color">
    </div>
</div>

<div class="form-group">
  <label><?php echo _l('inventory_received_number_prefix'); ?></label>
  <div  class="form-group" app-field-wrapper="inventory_received_number_prefix">
    <input type="text" id="inventory_received_number_prefix" name="inventory_received_number_prefix" class="form-control" value="<?php echo get_warehouse_option('inventory_received_number_prefix'); ?>"></div>
</div>

<div class="form-group">
  <label><?php echo _l('next_inventory_received_mumber'); ?></label>
<i class="fa fa-question-circle i_tooltip" data-toggle="tooltip" title="" data-original-title="<?php echo _l('next_inventory_received_mumber_tooltip'); ?>"></i>
  <div  class="form-group" app-field-wrapper="next_inventory_received_mumber">
    <input type="number" min="0" id="next_inventory_received_mumber" name="next_inventory_received_mumber" class="form-control" value="<?php echo wh_effective_next_number(get_warehouse_option('next_inventory_received_mumber'), get_option('wh_global_receipt_number_year'), date('Y')); ?>">
  </div>

</div>


<div class="row">
  <div class="col-md-12">
      <h5 class="no-margin font-bold h5-color"><?php echo _l('inventory_delivery_note') ?></h5>
      <hr class="hr-color">
    </div>
</div>

<div class="form-group">
  <label><?php echo _l('inventory_delivery_number_prefix'); ?></label>
  <div class="form-group" app-field-wrapper="inventory_delivery_number_prefix">
    <input type="text" id="inventory_delivery_number_prefix" name="inventory_delivery_number_prefix" class="form-control" value="<?php echo get_warehouse_option('inventory_delivery_number_prefix'); ?>"></div>
</div>

<div class="form-group">
  <label> <?php echo _l('next_inventory_delivery_mumber'); ?></label>
<i class="fa fa-question-circle i_tooltip" data-toggle="tooltip" title="" data-original-title="<?php echo _l('next_delivery_received_mumber_tooltip'); ?>"></i>

  <div  class="form-group" app-field-wrapper="next_inventory_delivery_mumber">
    <input type="number" min="0" id="next_inventory_delivery_mumber" name="next_inventory_delivery_mumber" class="form-control" value="<?php echo wh_effective_next_number(get_warehouse_option('next_inventory_delivery_mumber'), get_option('wh_global_delivery_number_year'), date('Y')); ?>"></div>
</div>


<!-- SARL VOILA : workflow des bons de livraison -->
<div class="row">
  <div class="col-md-12">
      <h5 class="no-margin font-bold h5-color"><?php echo _l('wh_wf_settings_title') ?></h5>
      <hr class="hr-color">
    </div>
</div>
<input type="hidden" name="wh_delivery_confirm_validate_workflow" value="0">
<div class="checkbox checkbox-primary">
  <input type="checkbox" id="wh_delivery_confirm_validate_workflow" name="wh_delivery_confirm_validate_workflow" value="1" <?php if(get_option('wh_delivery_confirm_validate_workflow') == 1){ echo 'checked'; } ?>>
  <label for="wh_delivery_confirm_validate_workflow"><?php echo _l('wh_wf_settings_enable'); ?></label>
</div>
<p class="text-muted"><?php echo _l('wh_wf_settings_help'); ?></p>

<!-- SARL VOILA : numérotation par groupe de produits -->
<div class="row mtop20">
  <div class="col-md-12">
      <h5 class="no-margin font-bold h5-color"><?php echo _l('wh_group_numbering_title') ?></h5>
      <hr class="hr-color">
    </div>
</div>
<input type="hidden" name="wh_numbering_by_commodity_group" value="0">
<div class="checkbox checkbox-primary">
  <input type="checkbox" id="wh_numbering_by_commodity_group" name="wh_numbering_by_commodity_group" value="1" <?php if(get_option('wh_numbering_by_commodity_group') == 1){ echo 'checked'; } ?>>
  <label for="wh_numbering_by_commodity_group"><?php echo _l('wh_group_numbering_enable'); ?></label>
</div>
<p class="text-muted"><?php echo _l('wh_group_numbering_help'); ?></p>

<input type="hidden" name="wh_number_include_year" value="0">
<div class="checkbox checkbox-primary">
  <input type="checkbox" id="wh_number_include_year" name="wh_number_include_year" value="1" <?php if(get_option('wh_number_include_year') == 1){ echo 'checked'; } ?>>
  <label for="wh_number_include_year"><?php echo _l('wh_number_include_year'); ?></label>
</div>
<p class="text-muted"><?php echo _l('wh_number_include_year_help'); ?></p>

<div class="form-group" app-field-wrapper="wh_group_number_padding">
  <label for="wh_group_number_padding"><?php echo _l('wh_group_number_padding'); ?></label>
  <input type="number" min="0" max="10" id="wh_group_number_padding" name="wh_group_number_padding" class="form-control" value="<?php echo (int) get_option('wh_group_number_padding'); ?>">
</div>

<?php $group_numbering = wh_get_group_numbering_list(); ?>
<?php if(count($group_numbering) == 0){ ?>
  <p class="text-warning"><?php echo _l('wh_group_numbering_no_group'); ?></p>
<?php } else { ?>
<div class="table-responsive">
  <table class="table table-bordered">
    <thead>
      <tr>
        <th><?php echo _l('commodity_group'); ?></th>
        <th><?php echo _l('wh_group_receipt_prefix'); ?></th>
        <th><?php echo _l('wh_group_receipt_next'); ?></th>
        <th><?php echo _l('wh_group_delivery_prefix'); ?></th>
        <th><?php echo _l('wh_group_delivery_next'); ?></th>
        <th><?php echo _l('wh_group_numbering_example'); ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($group_numbering as $group){ $gid = (int) $group['group_id']; ?>
        <tr>
          <td class="bold"><?php echo html_escape($group['group_name']); ?></td>
          <td><input type="text" class="form-control" name="group_numbering[<?php echo $gid; ?>][receipt_prefix]" value="<?php echo html_escape($group['receipt_prefix']); ?>"></td>
          <td><input type="number" min="1" class="form-control" name="group_numbering[<?php echo $gid; ?>][receipt_next_number]" value="<?php echo (int) $group['receipt_next_number']; ?>"></td>
          <td><input type="text" class="form-control" name="group_numbering[<?php echo $gid; ?>][delivery_prefix]" value="<?php echo html_escape($group['delivery_prefix']); ?>"></td>
          <td><input type="number" min="1" class="form-control" name="group_numbering[<?php echo $gid; ?>][delivery_next_number]" value="<?php echo (int) $group['delivery_next_number']; ?>"></td>
          <td class="text-muted">
            <?php echo html_escape(wh_format_group_number($group['receipt_prefix'], $group['receipt_next_number'])); ?><br>
            <?php echo html_escape(wh_format_group_number($group['delivery_prefix'], $group['delivery_next_number'])); ?>
          </td>
        </tr>
      <?php } ?>
    </tbody>
  </table>
</div>
<?php } ?>

<div class="row">
  <div class="col-md-12">
      <h5 class="no-margin font-bold h5-color"><?php echo _l('internal_delivery_note') ?></h5>
      <hr class="hr-color">
    </div>
</div>

<div class="form-group">
  <label><?php echo _l('internal_delivery_number_prefix'); ?></label>
  <div class="form-group" app-field-wrapper="internal_delivery_number_prefix">
    <input type="text" id="internal_delivery_number_prefix" name="internal_delivery_number_prefix" class="form-control" value="<?php echo get_warehouse_option('internal_delivery_number_prefix'); ?>"></div>
</div>

<div class="form-group">
  <label> <?php echo _l('next_internal_delivery_mumber'); ?></label>
<i class="fa fa-question-circle i_tooltip" data-toggle="tooltip" title="" data-original-title="<?php echo _l('next_delivery_received_mumber_tooltip'); ?>"></i>

  <div  class="form-group" app-field-wrapper="next_internal_delivery_mumber">
    <input type="number" min="0" id="next_internal_delivery_mumber" name="next_internal_delivery_mumber" class="form-control" value="<?php echo get_warehouse_option('next_internal_delivery_mumber'); ?>"></div>
</div>

<div class="row">
  <div class="col-md-12">
      <h5 class="no-margin font-bold h5-color"><?php echo _l('wh_packing_list') ?></h5>
      <hr class="hr-color">
    </div>
</div>

<div class="form-group">
  <label><?php echo _l('packing_list_number_prefix'); ?></label>
  <div class="form-group" app-field-wrapper="packing_list_number_prefix">
    <input type="text" id="packing_list_number_prefix" name="packing_list_number_prefix" class="form-control" value="<?php echo get_warehouse_option('packing_list_number_prefix'); ?>"></div>
</div>

<div class="form-group">
  <label> <?php echo _l('next_packing_list_number'); ?></label>
<i class="fa fa-question-circle i_tooltip" data-toggle="tooltip" title="" data-original-title="<?php echo _l('next_delivery_received_mumber_tooltip'); ?>"></i>

  <div  class="form-group" app-field-wrapper="next_packing_list_number">
    <input type="number" min="0" id="next_packing_list_number" name="next_packing_list_number" class="form-control" value="<?php echo get_warehouse_option('next_packing_list_number'); ?>"></div>
</div>

<div class="row">
  <div class="col-md-12">
      <h5 class="no-margin font-bold h5-color"><?php echo _l('item_sku_prefix') ?></h5>
      <hr class="hr-color">
    </div>
</div>

<div class="form-group">
  <label><?php echo _l('item_sku_prefix'); ?></label>
  <div class="form-group" app-field-wrapper="item_sku_prefix">
    <input type="text" id="item_sku_prefix" name="item_sku_prefix" class="form-control" value="<?php echo get_warehouse_option('item_sku_prefix'); ?>"></div>
</div>




<div class="clearfix"></div>

 <div class="modal-footer">
        <button type="submit" class="btn btn-info"><?php echo _l('submit'); ?></button>
    </div>
 <?php echo form_close(); ?>


</body>
</html>


