<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$CI          = &get_instance();
$invoice_id  = $CI->uri->segment(4);
$voila_type  = is_numeric($invoice_id) ? voila_get_invoice_document_type($invoice_id) : voila_requested_document_type();
?>
<script>
  (function($) {
    "use strict";
    var voilaDocumentType = <?php echo json_encode($voila_type); ?>;

    // Facture BL : le prix proposé est le "prix de vente BL" de l'article
    if (voilaDocumentType === 'bl') {
      $.ajaxPrefilter(function(options) {
        if (options.url && options.url.indexOf('invoice_items/get_item_by_id/') !== -1 && options.url.indexOf('document_type=') === -1) {
          options.url += (options.url.indexOf('?') === -1 ? '?' : '&') + 'document_type=bl';
        }
      });
    }

    // Le contrôle d'unicité du numéro tient compte du type de document (Facture / BL)
    $(function() {
      setTimeout(function() {
        var $number = $('#invoice-form input[name="number"]');
        if ($number.length === 0 || typeof $number.rules !== 'function' || !$('#invoice-form').data('validator')) {
          return;
        }
        $number.rules('remove', 'remote');
        $number.rules('add', {
          remote: {
            url: admin_url + 'invoices/validate_invoice_number',
            type: 'post',
            data: {
              number: function() { return $number.val(); },
              isedit: function() { return $number.data('isedit'); },
              original_number: function() { return $number.data('original-number'); },
              date: function() { return $('input[name="date"]').val(); },
              document_type: function() { return voilaDocumentType; }
            }
          },
          messages: {
            remote: app.lang.invoice_number_exists
          }
        });
      }, 0);
    });
  })(jQuery);
</script>
