<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
/*
 * SARL VOILA - Information importante : opérations non validées sur les mêmes articles.
 * Utilisation (JS) : whCheckPendingOperations({commodity_ids: [...], exclude_kind: 'delivery', exclude_id: 0}, function () { ...continuer... });
 */
?>
<div class="modal fade" id="wh-pending-operations-modal" tabindex="-1" role="dialog" data-backdrop="static">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header wh-pending-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-exclamation-triangle"></i> <?php echo _l('wh_pending_title'); ?></h4>
      </div>
      <div class="modal-body">
        <p class="wh-pending-intro"><?php echo _l('wh_pending_intro'); ?></p>
        <div class="table-responsive wh-pending-scroll">
          <table class="table table-condensed wh-pending-table">
            <thead>
              <tr>
                <th><?php echo _l('wh_pending_document'); ?></th>
                <th><?php echo _l('day_vouchers'); ?></th>
                <th><?php echo _l('wh_wf_status'); ?></th>
                <th><?php echo _l('wh_pending_items'); ?></th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div class="alert alert-warning no-mbot"><?php echo _l('wh_pending_advice'); ?></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('wh_pending_back'); ?></button>
        <button type="button" class="btn btn-warning" id="wh-pending-continue"><?php echo _l('wh_pending_continue'); ?></button>
      </div>
    </div>
  </div>
</div>
<style>
  #wh-pending-operations-modal .wh-pending-header { background: #fff7e6; border-bottom: 3px solid #FEC61E; }
  #wh-pending-operations-modal .wh-pending-header .modal-title { color: #92400e; font-weight: 700; }
  #wh-pending-operations-modal .wh-pending-intro { font-size: 14px; }
  #wh-pending-operations-modal .wh-pending-scroll { max-height: 50vh; overflow-y: auto; }
  #wh-pending-operations-modal .wh-pending-table td { vertical-align: top; }
  #wh-pending-operations-modal .wh-pending-table ul { margin: 0; padding-left: 16px; }
</style>
<script>
  window.whCheckPendingOperations = function (payload, onContinue) {
    "use strict";
    var $ = window.jQuery;
    payload = payload || {};
    if (typeof csrfData !== 'undefined') {
      payload[csrfData.token_name] = csrfData.hash;
    }
    if (!payload.commodity_ids || payload.commodity_ids.length === 0) {
      onContinue();
      return;
    }
    $.post(admin_url + 'warehouse/production/pending_operations', payload, null, 'json').done(function (response) {
      if (!response || !response.count) {
        onContinue();
        return;
      }
      var $modal = $('#wh-pending-operations-modal');
      var rows = '';
      $.each(response.operations, function (_, op) {
        var items = '<ul>';
        $.each(op.items, function (__, item) { items += '<li>' + $('<div>').text(item).html() + '</li>'; });
        items += '</ul>';
        rows += '<tr>' +
          '<td><a href="' + op.link + '" target="_blank"><strong>' + $('<div>').text(op.code).html() + '</strong></a><br><small class="text-muted">' + $('<div>').text(op.type).html() + '</small></td>' +
          '<td>' + op.date + '</td>' +
          '<td>' + op.status_html + '</td>' +
          '<td>' + items + '</td>' +
          '</tr>';
      });
      $modal.find('tbody').html(rows);
      $('#wh-pending-continue').off('click').on('click', function () {
        $modal.modal('hide');
        onContinue();
      });
      $modal.modal('show');
    }).fail(function () {
      onContinue();
    });
  };
</script>
