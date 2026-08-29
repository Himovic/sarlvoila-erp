<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">
        <div class="panel_s">
          <div class="panel-body">
            <div class="_buttons">
              <a href="<?php echo admin_url('data_closure/closure'); ?>" class="btn btn-primary"><?php echo _l('data_closure_add'); ?></a>
            </div>
            <hr class="hr-panel-heading" />
            <table class="table dt-table">
              <thead><tr><th><?php echo _l('name'); ?></th><th><?php echo _l('type'); ?></th><th><?php echo _l('data_closure_duration'); ?></th><th><?php echo _l('data_closure_scope'); ?></th><th><?php echo _l('options'); ?></th></tr></thead>
              <tbody>
                <?php foreach ($closures as $closure) { ?>
                  <tr>
                    <td><?php echo html_escape($closure['name']); ?><br><small><?php echo $closure['active'] ? _l('data_closure_active') : _l('data_closure_inactive'); ?></small></td>
                    <td><?php echo html_escape($types[$closure['closure_type']] ?? $closure['closure_type']); ?></td>
                    <td><?php echo _dt($closure['start_at']); ?> - <?php echo _dt($closure['end_at']); ?></td>
                    <td><?php echo $closure['closure_type'] === 'period' ? html_escape($closure['date_from'] . ' - ' . $closure['date_to']) : html_escape(($closure['rel_id'] ? '#' . $closure['rel_id'] : _l('data_closure_all_records'))); ?></td>
                    <td>
                      <a href="<?php echo admin_url('data_closure/closure/' . $closure['id']); ?>" class="btn btn-default btn-icon"><i class="fa fa-pencil-square-o"></i></a>
                      <a href="<?php echo admin_url('data_closure/delete/' . $closure['id']); ?>" class="btn btn-danger btn-icon _delete"><i class="fa fa-remove"></i></a>
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
