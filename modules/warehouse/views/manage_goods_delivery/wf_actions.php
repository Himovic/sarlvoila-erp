<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
/*
 * Bloc du workflow SARL VOILA (Brouillon -> Confirmé -> Validé)
 * Variables : $goods_delivery, $wf_redirect ('edit' ou '')
 */
$wf_status   = wh_delivery_wf_status($goods_delivery);
$wf_redirect = isset($wf_redirect) && $wf_redirect != '' ? '?redirect=' . $wf_redirect : '';
?>
<?php if (wh_delivery_workflow_enabled()) { ?>
<div class="wh-wf-actions mbot15">
  <span class="bold"><?php echo _l('wh_wf_status'); ?> :</span> <?php echo wh_delivery_wf_status_html($goods_delivery); ?>

  <?php if (!empty($goods_delivery->wf_confirmed_by) && $wf_status != 'draft') { ?>
    <span class="text-muted mleft10"><?php echo _l('wh_wf_confirmed_by_on', [get_staff_full_name($goods_delivery->wf_confirmed_by), _dt($goods_delivery->wf_confirmed_at)]); ?></span>
  <?php } ?>
  <?php if (!empty($goods_delivery->wf_validated_by) && $wf_status == 'validated') { ?>
    <span class="text-muted mleft10"><?php echo _l('wh_wf_validated_by_on', [get_staff_full_name($goods_delivery->wf_validated_by), _dt($goods_delivery->wf_validated_at)]); ?></span>
  <?php } ?>

  <div class="mtop10">
    <?php if ($wf_status == 'draft' && wh_delivery_can('edit')) { ?>
      <a href="<?php echo admin_url('warehouse/goods_delivery/' . $goods_delivery->id); ?>" class="btn btn-default"><i class="fa fa-pencil"></i> <?php echo _l('edit'); ?></a>
    <?php } ?>
    <?php if ($wf_status == 'draft' && wh_delivery_can('confirm')) { ?>
      <a href="<?php echo admin_url('warehouse/confirm_delivery/' . $goods_delivery->id . $wf_redirect); ?>" class="btn btn-info _delete"><i class="fa fa-check"></i> <?php echo _l('wh_wf_action_confirm'); ?></a>
    <?php } ?>
    <?php if ($wf_status == 'confirmed' && (wh_delivery_can('confirm') || wh_delivery_can('validate'))) { ?>
      <a href="<?php echo admin_url('warehouse/unconfirm_delivery/' . $goods_delivery->id . $wf_redirect); ?>" class="btn btn-default _delete"><i class="fa fa-undo"></i> <?php echo _l('wh_wf_action_unconfirm'); ?></a>
    <?php } ?>
    <?php if ($wf_status == 'confirmed' && wh_delivery_can('validate')) { ?>
      <a href="<?php echo admin_url('warehouse/validate_delivery/' . $goods_delivery->id . $wf_redirect); ?>" class="btn btn-success _delete"><i class="fa fa-check-circle"></i> <?php echo _l('wh_wf_action_validate'); ?></a>
    <?php } ?>
  </div>
  <?php if ($wf_status == 'draft') { ?>
    <p class="text-muted mtop5"><small><?php echo _l('wh_wf_help_draft'); ?></small></p>
  <?php } elseif ($wf_status == 'confirmed') { ?>
    <p class="text-muted mtop5"><small><?php echo _l('wh_wf_help_confirmed'); ?></small></p>
  <?php } ?>
</div>
<?php } ?>
