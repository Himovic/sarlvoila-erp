<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-8 col-md-offset-2">
        <h4 class="tw-mt-0 tw-font-bold tw-text-lg tw-text-neutral-700"><?php echo $title; ?></h4>
        <?php echo form_open(admin_url('voila_custom/settings')); ?>
        <div class="panel_s">
          <div class="panel-body">

            <h4 class="bold"><?php echo _l('voila_bl_invoices'); ?></h4>
            <hr />
            <div class="row">
              <div class="col-md-6">
                <?php echo render_input('voila_bl_prefix', 'voila_settings_bl_prefix', get_option('voila_bl_prefix')); ?>
              </div>
              <div class="col-md-6">
                <?php echo render_input('voila_next_bl_number', 'voila_settings_bl_next_number', get_option('voila_next_bl_number'), 'number', ['min' => 1]); ?>
              </div>
            </div>
            <div class="checkbox checkbox-primary">
              <input type="checkbox" id="voila_bl_auto_create_delivery" name="voila_bl_auto_create_delivery" value="1" <?php if (get_option('voila_bl_auto_create_delivery') == 1) { echo 'checked'; } ?>>
              <label for="voila_bl_auto_create_delivery"><?php echo _l('voila_settings_bl_auto_delivery'); ?></label>
            </div>
            <p class="text-muted"><?php echo _l('voila_settings_bl_auto_delivery_help'); ?></p>

            <h4 class="bold mtop30"><?php echo _l('voila_feature_sale_prices'); ?></h4>
            <hr />
            <p><?php echo _l('voila_settings_finished_groups_help'); ?></p>
            <div class="checkbox checkbox-primary">
              <input type="checkbox" id="voila_finished_auto" name="voila_finished_auto" value="1" <?php if ($finished_auto) { echo 'checked'; } ?>>
              <label for="voila_finished_auto"><?php echo _l('voila_settings_finished_auto'); ?></label>
            </div>
            <div class="form-group">
              <label for="voila_finished_product_groups"><?php echo _l('voila_settings_finished_groups'); ?></label>
              <select name="voila_finished_product_groups[]" id="voila_finished_product_groups" class="selectpicker" multiple data-width="100%" data-live-search="true" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
                <?php foreach ($items_groups as $group) { ?>
                  <option value="<?php echo $group['id']; ?>" <?php if (in_array((int) $group['id'], $finished_groups, true)) { echo 'selected'; } ?>><?php echo html_escape($group['name']); ?></option>
                <?php } ?>
              </select>
            </div>
            <p class="text-muted"><?php echo _l('voila_settings_roles_help'); ?></p>

            <h4 class="bold mtop30"><?php echo _l('voila_settings_item_visibility'); ?></h4>
            <hr />
            <p><?php echo _l('voila_settings_item_visibility_help'); ?></p>
            <div class="table-responsive">
              <table class="table table-bordered">
                <thead>
                  <tr>
                    <th style="width:35%"><?php echo _l('voila_settings_role'); ?></th>
                    <th><?php echo _l('voila_settings_visible_groups'); ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($roles as $role) { $rid = (int) $role['roleid']; ?>
                    <tr>
                      <td class="bold"><?php echo html_escape($role['name']); ?></td>
                      <td>
                        <select name="voila_role_item_groups[<?php echo $rid; ?>][]" class="selectpicker" multiple data-width="100%" data-none-selected-text="<?php echo _l('voila_settings_all_items'); ?>">
                          <?php foreach ($items_groups as $group) { ?>
                            <option value="<?php echo $group['id']; ?>" <?php if (isset($role_groups[$rid]) && in_array((int) $group['id'], $role_groups[$rid], true)) { echo 'selected'; } ?>><?php echo html_escape($group['name']); ?></option>
                          <?php } ?>
                        </select>
                      </td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="panel-footer text-right">
            <button type="submit" class="btn btn-primary"><?php echo _l('submit'); ?></button>
          </div>
        </div>
        <?php echo form_close(); ?>
      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
<script>
  $(function() {
    var toggle = function() {
      $('#voila_finished_product_groups').prop('disabled', $('#voila_finished_auto').is(':checked')).selectpicker('refresh');
    };
    $('#voila_finished_auto').on('change', toggle);
    toggle();
  });
</script>
</body>
</html>
