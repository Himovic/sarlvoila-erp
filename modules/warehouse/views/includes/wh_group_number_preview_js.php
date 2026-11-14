<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<script>
  // Aperçu du numéro du document selon le groupe de produits choisi (SARL VOILA)
  (function($) {
    "use strict";
    $(document).on('change', '#commodity_group_id', function() {
      var type = $(this).data('preview-type');
      var group = $(this).val() ? $(this).val() : 0;
      var target = type === 'receipt' ? '#goods_receipt_code' : '#goods_delivery_code';
      $.get(admin_url + 'warehouse/preview_document_number/' + type + '/' + group, function(response) {
        $(target).val(response.number);
      }, 'json');
    });
  })(jQuery);
</script>
