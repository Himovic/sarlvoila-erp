  function get_data_inventory_valuation_report() {
    "use strict";

      var formData = new FormData();
            formData.append("csrf_token_name", $('input[name="csrf_token_name"]').val());
            formData.append("from_date", $('input[name="from_date"]').val());
            formData.append("to_date", $('input[name="to_date"]').val());
            formData.append("warehouse_id", $('select[id="warehouse_filter"]').val());
        $.ajax({ 
              url: admin_url + 'warehouse/get_data_inventory_valuation_report', 
              method: 'post', 
              data: formData, 
              contentType: false, 
              processData: false
          }).done(function(response) {
         var response = JSON.parse(response);

            $('#stock_s_report').html('');
            $('#stock_s_report').append(response.value);
           
      });

      
  }

  function stock_submit(invoker){
    "use strict";
    $('#print_report').submit(); 
  }

  // PDF détaillé du rapport d'évaluation des stocks (SARL VOILA)
  function inventory_valuation_report_pdf(output_type) {
    "use strict";
    var warehouses = $('select[id="warehouse_filter"]').val();
    var params = {
      from_date: $('input[name="from_date"]').val(),
      to_date: $('input[name="to_date"]').val(),
      warehouse_id: warehouses ? warehouses.join(',') : ''
    };
    if (output_type) {
      params.output_type = output_type;
    }
    var url = admin_url + 'warehouse/inventory_valuation_report_pdf?' + $.param(params);
    if (output_type === 'I') {
      window.open(url, '_blank');
    } else {
      window.location.href = url;
    }
  }
