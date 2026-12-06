<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Voila_custom extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('voila_custom/voila_custom_model');
    }

    public function index()
    {
        redirect(admin_url('voila_custom/global_state'));
    }

    /* -----------------------------------------------------------------
     * Paramètres
     * --------------------------------------------------------------- */

    public function settings()
    {
        if (!is_admin()) {
            access_denied('voila_custom');
        }

        if ($this->input->post()) {
            $data = $this->input->post();

            update_option('voila_bl_prefix', trim($data['voila_bl_prefix']));
            update_option('voila_next_bl_number', max(1, (int) $data['voila_next_bl_number']));
            update_option('voila_bl_auto_create_delivery', isset($data['voila_bl_auto_create_delivery']) ? 1 : 0);

            $groups = isset($data['voila_finished_product_groups']) ? array_map('intval', (array) $data['voila_finished_product_groups']) : [];
            update_option('voila_finished_product_groups', isset($data['voila_finished_auto']) ? '' : json_encode(array_values($groups)));

            // visibilité des articles par rôle
            $role_groups = [];
            if (isset($data['voila_role_item_groups']) && is_array($data['voila_role_item_groups'])) {
                foreach ($data['voila_role_item_groups'] as $roleid => $role_group_ids) {
                    $role_group_ids = array_values(array_filter(array_map('intval', (array) $role_group_ids)));
                    if ((int) $roleid > 0 && count($role_group_ids) > 0) {
                        $role_groups[(int) $roleid] = $role_group_ids;
                    }
                }
            }
            update_option('voila_role_item_groups', json_encode($role_groups));

            set_alert('success', _l('settings_updated'));
            redirect(admin_url('voila_custom/settings'));
        }

        $this->load->model('invoice_items_model');
        $data['items_groups']    = $this->invoice_items_model->get_groups();
        $data['finished_groups'] = voila_finished_group_ids();
        $data['finished_auto']   = get_option('voila_finished_product_groups') === '';
        $this->load->model('roles_model');
        $data['roles']           = $this->roles_model->get();
        $data['role_groups']     = voila_role_item_groups();
        $data['title']           = _l('voila_settings');
        $this->load->view('settings', $data);
    }

    /* -----------------------------------------------------------------
     * Solde initial client
     * --------------------------------------------------------------- */

    public function save_opening_balance($clientid)
    {
        if (!voila_can_edit_opening_balance()) {
            access_denied('voila_opening_balance');
        }

        $result = $this->voila_custom_model->save_opening_balance($clientid, $this->input->post());
        set_alert($result['success'] ? 'success' : 'warning', $result['message']);
        redirect(admin_url('clients/client/' . $clientid . '?group=voila_opening_balance'));
    }

    public function add_opening_balance_payment($clientid)
    {
        if (!voila_can_edit_opening_balance()) {
            access_denied('voila_opening_balance');
        }

        $result = $this->voila_custom_model->add_opening_balance_payment($clientid, $this->input->post());
        set_alert($result['success'] ? 'success' : 'warning', $result['message']);
        redirect(admin_url('clients/client/' . $clientid . '?group=voila_opening_balance'));
    }

    public function delete_opening_balance_payment($id)
    {
        if (!voila_can_edit_opening_balance()) {
            access_denied('voila_opening_balance');
        }

        $payment = $this->voila_custom_model->delete_opening_balance_payment($id);
        if ($payment) {
            set_alert('success', _l('deleted', _l('payment')));
            redirect(admin_url('clients/client/' . $payment->clientid . '?group=voila_opening_balance'));
        }

        redirect(admin_url('clients'));
    }

    /* -----------------------------------------------------------------
     * Etats globaux : Facturation / Facturation BL avec règlements
     * --------------------------------------------------------------- */

    private function can_view_reports()
    {
        return is_admin() || staff_can('view', 'voila_reports');
    }

    private function global_state_filters()
    {
        $from = $this->input->get('from');
        $to   = $this->input->get('to');

        return [
            'document_type'     => voila_normalize_document_type($this->input->get('document_type')),
            'from'              => $from ? to_sql_date($from) : date('Y-01-01'),
            'to'                => $to ? to_sql_date($to) : date('Y-m-d'),
            'clientid'          => $this->input->get('clientid'),
            'status'            => $this->input->get('status') ? (array) $this->input->get('status') : [],
            'payment_state'     => in_array($this->input->get('payment_state'), ['paid', 'unpaid', 'partial']) ? $this->input->get('payment_state') : '',
            'include_cancelled' => $this->input->get('include_cancelled') ? 1 : 0,
            'show_payments'     => $this->input->get('show_payments') === '0' ? 0 : 1,
        ];
    }

    public function global_state()
    {
        if (!$this->can_view_reports()) {
            access_denied('voila_reports');
        }

        $this->load->model('invoices_model');
        $filters = $this->global_state_filters();

        $data['report']           = $this->voila_custom_model->get_global_state($filters);
        $data['opening_balances'] = $filters['document_type'] == 'invoice' && voila_opening_balance_supported()
            ? $this->voila_custom_model->get_opening_balances($filters['clientid'])
            : [];
        $data['filters']   = $filters;
        $data['statuses']  = $this->invoices_model->get_statuses();
        $data['clients']   = $this->clients_model->get('', [db_prefix() . 'clients.active' => 1]);
        $data['title']     = $filters['document_type'] == 'bl' ? _l('voila_global_state_bl') : _l('voila_global_state_invoices');
        $data['query']     = http_build_query($this->input->get() ?: ['document_type' => $filters['document_type']]);

        $this->load->view('reports/global_state', $data);
    }

    public function global_state_pdf()
    {
        if (!$this->can_view_reports()) {
            access_denied('voila_reports');
        }

        $this->load->model('invoices_model');
        $filters = $this->global_state_filters();

        $report                     = $this->voila_custom_model->get_global_state($filters);
        $report['opening_balances'] = $filters['document_type'] == 'invoice' && voila_opening_balance_supported()
            ? $this->voila_custom_model->get_opening_balances($filters['clientid'])
            : [];
        $report['title'] = $filters['document_type'] == 'bl' ? _l('voila_global_state_bl') : _l('voila_global_state_invoices');

        try {
            $pdf = app_pdf('voila_global_state', module_dir_path(VOILA_CUSTOM_MODULE_NAME, 'libraries/pdf/Voila_global_state_pdf.php'), $report);
        } catch (Exception $e) {
            echo html_entity_decode($e->getMessage());
            die;
        }

        $type = $this->input->get('output_type') ? $this->input->get('output_type') : 'D';
        if (ob_get_length()) {
            ob_end_clean();
        }
        $pdf->Output(slug_it($report['title']) . '_' . date('Ymd') . '.pdf', $type);
    }

    /**
     * Export CSV (ouvrable dans Excel)
     */
    public function global_state_csv()
    {
        if (!$this->can_view_reports()) {
            access_denied('voila_reports');
        }

        $this->load->model('invoices_model');
        $filters = $this->global_state_filters();
        $report  = $this->voila_custom_model->get_global_state($filters);
        $title   = $filters['document_type'] == 'bl' ? _l('voila_global_state_bl') : _l('voila_global_state_invoices');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . slug_it($title) . '_' . date('Ymd') . '.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel
        $sep = ';';

        fputcsv($out, [
            _l('voila_col_number'), _l('voila_col_date'), _l('voila_col_duedate'), _l('voila_col_client'),
            _l('voila_col_subtotal'), _l('voila_col_tax'), _l('voila_col_total'), _l('voila_col_paid'),
            _l('voila_col_credits'), _l('voila_col_remaining'), _l('voila_col_status'), _l('voila_col_payments'),
        ], $sep);

        $number = function ($value) {
            return number_format((float) $value, 2, ',', '');
        };

        foreach ($report['rows'] as $row) {
            $payments = [];
            foreach ($row['payments'] as $payment) {
                $payments[] = _d($payment['date']) . ' ' . $payment['paymentmode_name'] . ' ' . $number($payment['amount']);
            }
            fputcsv($out, [
                $row['formatted_number'], _d($row['date']), _d($row['duedate']), $row['company'],
                $number($row['subtotal']), $number($row['total_tax']), $number($row['total']), $number($row['paid']),
                $number($row['credits']), $number($row['remaining']), format_invoice_status($row['status'], '', false), implode(' | ', $payments),
            ], $sep);
        }

        $t = $report['totals'];
        fputcsv($out, [_l('voila_total') . ' (' . $t['count'] . ')', '', '', '', $number($t['subtotal']), $number($t['total_tax']), $number($t['total']), $number($t['paid']), $number($t['credits']), $number($t['remaining']), '', ''], $sep);
        fclose($out);
        die;
    }
}
