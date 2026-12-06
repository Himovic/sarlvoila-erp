<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php $is_export = $type == WH_PROD_EXPORT; ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">
        <div class="panel_s">
          <div class="panel-body">
            <div class="wh-prod-heading">
              <div>
                <h4 class="no-margin font-bold">
                  <i class="fa <?php echo $is_export ? 'fa-sign-out' : 'fa-sign-in'; ?>" aria-hidden="true"></i>
                  <?php echo html_escape($title); ?>
                </h4>
                <p class="text-muted mtop5 no-mbot">
                  <?php echo $is_export ? _l('wh_prod_export_help') : _l('wh_prod_reception_help'); ?>
                  &nbsp;·&nbsp;<i class="fa fa-home"></i> <?php echo html_escape(wh_default_warehouse_name()); ?>
                </p>
              </div>
              <?php if (has_permission('warehouse', '', 'create') || has_permission('warehouse', '', 'edit') || is_admin()) { ?>
                <a href="<?php echo admin_url('warehouse/production/form/' . $type); ?>" class="btn btn-primary">
                  <i class="fa fa-plus"></i> <?php echo $is_export ? _l('wh_prod_export_new') : _l('wh_prod_reception_new'); ?>
                </a>
              <?php } ?>
            </div>
            <hr />
            <div class="row mbot15">
              <div class="col-md-3">
                <select id="wh_prod_status_filter" class="selectpicker" data-width="100%">
                  <option value=""><?php echo _l('wh_prod_all_statuses'); ?></option>
                  <option value="draft"><?php echo _l('wh_wf_status_draft'); ?></option>
                  <option value="confirmed"><?php echo _l('wh_wf_status_confirmed'); ?></option>
                  <option value="validated"><?php echo _l('wh_wf_status_validated'); ?></option>
                </select>
              </div>
            </div>
            <?php render_datatable([
                _l('wh_prod_number'),
                _l('day_vouchers'),
                _l('wh_prod_department'),
                _l('wh_prod_responsible'),
                _l('wh_prod_lines'),
                _l('wh_prod_total_quantity'),
                _l('wh_wf_status'),
            ], 'wh_production_moves'); ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
<style>
  .wh-prod-heading { display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap; }
</style>
<script>
  $(function () {
    "use strict";
    var params = { status: '#wh_prod_status_filter' };
    var table = $('.table-wh_production_moves');
    initDataTable(table, admin_url + 'warehouse/production/table/<?php echo $type; ?>', [], [4, 5], params, [1, 'desc']);
    $('#wh_prod_status_filter').on('change', function () { table.DataTable().ajax.reload(); });
  });
</script>
</body>
</html>
