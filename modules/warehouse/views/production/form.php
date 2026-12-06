<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$is_export = $type == WH_PROD_EXPORT;
$editing   = isset($document);
$lines     = $editing ? $document->items : [];
$action    = admin_url('warehouse/production/form/' . $type . ($editing ? '/' . $document->id : ''));
?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">
        <?php echo form_open($action, ['id' => 'wh-production-form', 'autocomplete' => 'off']); ?>
        <div class="panel_s">
          <div class="panel-body">
            <div class="wh-prod-title">
              <span class="wh-prod-badge <?php echo $is_export ? 'is-export' : 'is-reception'; ?>">
                <i class="fa <?php echo $is_export ? 'fa-sign-out' : 'fa-sign-in'; ?>"></i>
              </span>
              <div>
                <h4 class="no-margin font-bold"><?php echo $editing ? html_escape($document->code) : html_escape($title); ?></h4>
                <p class="text-muted no-mbot"><?php echo $is_export ? _l('wh_prod_export_flow') : _l('wh_prod_reception_flow'); ?></p>
              </div>
            </div>
            <hr />

            <div class="row">
              <div class="col-md-3">
                <div class="form-group">
                  <label><?php echo _l('wh_prod_number'); ?></label>
                  <input type="text" class="form-control" value="<?php echo html_escape($next_number); ?>" disabled>
                  <?php if (!$editing) { ?><small class="text-muted"><?php echo _l('wh_prod_number_help'); ?></small><?php } ?>
                </div>
              </div>
              <div class="col-md-3">
                <?php echo render_date_input('date_add', 'day_vouchers', _d($editing ? $document->date_add : date('Y-m-d'))); ?>
              </div>
              <div class="col-md-3">
                <?php echo render_input('department_name', $is_export ? 'wh_prod_destination' : 'wh_prod_origin', $editing ? $document->department_name : get_option('wh_prod_department_name')); ?>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label for="responsible_id"><?php echo _l('wh_prod_responsible'); ?></label>
                  <select name="responsible_id" id="responsible_id" class="selectpicker" data-width="100%" data-live-search="true">
                    <?php $responsible = $editing ? $document->responsible_id : get_staff_user_id(); ?>
                    <?php foreach ($staff as $member) { ?>
                      <option value="<?php echo $member['staffid']; ?>" <?php if ($responsible == $member['staffid']) { echo 'selected'; } ?>><?php echo html_escape($member['firstname'] . ' ' . $member['lastname']); ?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-3">
                <div class="form-group">
                  <label><?php echo _l('wh_prod_col_warehouse'); ?></label>
                  <input type="text" class="form-control" value="<?php echo html_escape($warehouse_name); ?>" disabled>
                </div>
              </div>
              <div class="col-md-9">
                <?php echo render_textarea('description', 'wh_prod_col_note', $editing ? $document->description : '', ['rows' => 2]); ?>
              </div>
            </div>

            <h5 class="bold mtop15"><?php echo _l('wh_prod_items'); ?></h5>
            <div class="table-responsive">
              <table class="table wh-prod-lines" id="wh-prod-lines">
                <thead>
                  <tr>
                    <th style="width:40%"><?php echo _l('wh_prod_col_item'); ?></th>
                    <?php if ($is_export) { ?><th class="text-right" style="width:14%"><?php echo _l('wh_prod_available'); ?></th><?php } ?>
                    <th class="text-right" style="width:16%"><?php echo _l('wh_prod_col_quantity'); ?></th>
                    <th style="width:8%"><?php echo _l('wh_prod_col_unit'); ?></th>
                    <th><?php echo _l('wh_prod_col_note'); ?></th>
                    <th style="width:44px"></th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <button type="button" class="btn btn-default" id="wh-prod-add-line"><i class="fa fa-plus"></i> <?php echo _l('wh_prod_add_line'); ?></button>
          </div>
          <div class="panel-footer text-right">
            <a href="<?php echo admin_url('warehouse/production/' . ($is_export ? 'exports' : 'receptions')); ?>" class="btn btn-default"><?php echo _l('close'); ?></a>
            <button type="submit" class="btn btn-primary" id="wh-prod-submit"><?php echo _l('submit'); ?></button>
          </div>
        </div>
        <?php echo form_close(); ?>
      </div>
    </div>
  </div>
</div>

<!-- modèle du sélecteur d'articles -->
<script type="text/template" id="wh-prod-item-options">
  <option value=""></option>
  <?php foreach ($items as $group_name => $group_items) { ?>
    <optgroup label="<?php echo html_escape($group_name); ?>">
      <?php foreach ($group_items as $item) { ?>
        <option value="<?php echo $item['id']; ?>" data-unit="<?php echo html_escape($item['unit_name']); ?>" data-subtext="<?php echo html_escape($item['commodity_code']); ?>"><?php echo html_escape($item['description']); ?></option>
      <?php } ?>
    </optgroup>
  <?php } ?>
</script>

<?php $this->load->view('warehouse/includes/wh_pending_operations_modal'); ?>
<?php init_tail(); ?>
<style>
  .wh-prod-title { display: flex; align-items: center; gap: 14px; }
  .wh-prod-badge { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; color: #fff; }
  .wh-prod-badge.is-export { background: #E02525; }
  .wh-prod-badge.is-reception { background: #16a34a; }
  .wh-prod-lines td { vertical-align: middle !important; }
  .wh-prod-lines input.wh-qty { text-align: right; font-weight: 600; font-size: 15px; height: 38px; }
  .wh-prod-lines .wh-available { font-weight: 600; }
  .wh-prod-lines .wh-available.is-short { color: #dc2626; }
</style>
<script>
  (function ($) {
    "use strict";
    var isExport = <?php echo $is_export ? 'true' : 'false'; ?>;
    var lineIndex = 0;
    var existing = <?php echo json_encode(array_map(function ($l) {
        return ['commodity_code' => $l['commodity_code'], 'quantities' => (float) $l['quantities'], 'note' => $l['note']];
    }, $lines)); ?>;

    function formatNumber(value) {
      return (parseFloat(value) || 0).toLocaleString('fr-FR', { maximumFractionDigits: 3 });
    }

    function refreshAvailable($row) {
      var itemId = $row.find('select.wh-item').val();
      var $unit = $row.find('.wh-unit');
      var option = $row.find('select.wh-item option:selected');
      $unit.text(option.data('unit') || '');
      if (!isExport) { return; }
      var $available = $row.find('.wh-available');
      if (!itemId) { $available.text('').data('qty', 0); return; }
      $.get(admin_url + 'warehouse/production/item_stock/' + itemId, function (response) {
        $available.text(formatNumber(response.available)).data('qty', parseFloat(response.available) || 0);
        checkShort($row);
      }, 'json');
    }

    function checkShort($row) {
      if (!isExport) { return; }
      var available = parseFloat($row.find('.wh-available').data('qty')) || 0;
      var qty = parseFloat(String($row.find('.wh-qty').val()).replace(',', '.')) || 0;
      $row.find('.wh-available').toggleClass('is-short', qty > available);
    }

    function addLine(data) {
      data = data || {};
      var i = lineIndex++;
      var html = '<tr>' +
        '<td><select class="wh-item" name="items[' + i + '][commodity_code]" data-width="100%" data-live-search="true" data-none-selected-text="<?php echo _l('wh_prod_choose_item'); ?>">' + $('#wh-prod-item-options').html() + '</select></td>' +
        (isExport ? '<td class="text-right"><span class="wh-available"></span></td>' : '') +
        '<td><input type="number" step="any" min="0" class="form-control wh-qty" name="items[' + i + '][quantities]"></td>' +
        '<td><span class="wh-unit text-muted"></span></td>' +
        '<td><input type="text" class="form-control" name="items[' + i + '][note]"></td>' +
        '<td><button type="button" class="btn btn-danger btn-icon wh-remove-line"><i class="fa fa-trash"></i></button></td>' +
        '</tr>';
      var $row = $(html).appendTo('#wh-prod-lines tbody');
      var $select = $row.find('select.wh-item');
      if (data.commodity_code) { $select.val(String(data.commodity_code)); }
      if (data.quantities) { $row.find('.wh-qty').val(data.quantities); }
      if (data.note) { $row.find('input[name$="[note]"]').val(data.note); }
      $select.selectpicker({ showSubtext: true });
      if (data.commodity_code) { refreshAvailable($row); }
      return $row;
    }

    $('#wh-prod-add-line').on('click', function () {
      var $row = addLine();
      $row.find('select.wh-item').selectpicker('toggle');
    });

    $('#wh-prod-lines').on('changed.bs.select', 'select.wh-item', function () {
      refreshAvailable($(this).closest('tr'));
    });
    $('#wh-prod-lines').on('input', '.wh-qty', function () { checkShort($(this).closest('tr')); });
    $('#wh-prod-lines').on('click', '.wh-remove-line', function () {
      $(this).closest('tr').remove();
      if ($('#wh-prod-lines tbody tr').length === 0) { addLine(); }
    });

    if (existing.length) {
      $.each(existing, function (_, line) { addLine(line); });
    } else {
      addLine();
    }

    var confirmedSubmit = false;
    $('#wh-production-form').on('submit', function (e) {
      if (confirmedSubmit) { return true; }
      e.preventDefault();
      var ids = [];
      var valid = 0;
      $('#wh-prod-lines tbody tr').each(function () {
        var id = $(this).find('select.wh-item').val();
        var qty = parseFloat(String($(this).find('.wh-qty').val()).replace(',', '.')) || 0;
        if (id && qty > 0) { ids.push(id); valid++; }
      });
      if (valid === 0) {
        alert_float('warning', "<?php echo _l('wh_prod_no_items'); ?>");
        return false;
      }
      var form = this;
      whCheckPendingOperations({
        commodity_ids: ids,
        exclude_kind: isExport ? 'delivery' : 'receipt',
        exclude_id: <?php echo $editing ? (int) $document->id : 0; ?>
      }, function () {
        confirmedSubmit = true;
        $('#wh-prod-submit').prop('disabled', true);
        form.submit();
      });
      return false;
    });
  })(jQuery);
</script>
</body>
</html>
