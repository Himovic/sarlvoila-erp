<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * SARL VOILA - Exportations vers la production / Réceptions de la production
 * URL : admin/warehouse/production/...
 */
class Production extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('warehouse/warehouse_model');
        $this->load->model('warehouse/wh_production_model');
    }

    private function require_view()
    {
        if (!has_permission('warehouse', '', 'view') && !is_admin()) {
            access_denied('warehouse');
        }
    }

    private function require_create()
    {
        if (!has_permission('warehouse', '', 'create') && !has_permission('warehouse', '', 'edit') && !is_admin()) {
            access_denied('warehouse');
        }
    }

    /**
     * Liste
     */
    public function index($type = WH_PROD_EXPORT)
    {
        $this->require_view();
        $type = wh_prod_normalize_type($type);

        $data['type']  = $type;
        $data['title'] = $type == WH_PROD_EXPORT ? _l('wh_prod_exports') : _l('wh_prod_receptions');
        $this->load->view('production/manage', $data);
    }

    public function exports()
    {
        $this->index(WH_PROD_EXPORT);
    }

    public function receptions()
    {
        $this->index(WH_PROD_RECEPTION);
    }

    /**
     * Données de la liste (datatables)
     */
    public function table($type = WH_PROD_EXPORT)
    {
        $this->require_view();
        $this->app->get_table_data(module_views_path('warehouse', 'production/table'), ['type' => wh_prod_normalize_type($type)]);
    }

    /**
     * Formulaire création / modification
     */
    public function form($type = WH_PROD_EXPORT, $id = '')
    {
        $this->require_create();
        $type = wh_prod_normalize_type($type);

        if ($this->input->post()) {
            $result = $this->wh_production_model->save($type, $this->input->post(), $id != '' ? (int) $id : null);
            set_alert($result['success'] ? 'success' : 'warning', $result['message']);
            if ($result['success']) {
                redirect(admin_url('warehouse/production/view/' . $type . '/' . $result['id']));
            }
            redirect(admin_url('warehouse/production/form/' . $type . ($id != '' ? '/' . $id : '')));
        }

        $data['type'] = $type;
        if ($id != '') {
            $document = $this->wh_production_model->get($type, $id);
            if (!$document) {
                blank_page(_l('wh_wf_not_found'), 'danger');
            }
            if (wh_prod_status($document) != 'draft') {
                set_alert('warning', _l('wh_prod_only_draft_editable'));
                redirect(admin_url('warehouse/production/view/' . $type . '/' . $id));
            }
            $data['document'] = $document;
        }

        $data['title']          = $type == WH_PROD_EXPORT ? _l('wh_prod_export_new') : _l('wh_prod_reception_new');
        $data['next_number']    = isset($data['document']) ? $data['document']->code : wh_prod_preview_number($type);
        $data['items']          = $this->wh_production_model->get_items_for_select();
        $data['staff']          = $this->warehouse_model->get_staff();
        $data['warehouse_name'] = wh_default_warehouse_name();

        $this->load->view('production/form', $data);
    }

    /**
     * Fiche
     */
    public function view($type = WH_PROD_EXPORT, $id = '')
    {
        $this->require_view();
        $type     = wh_prod_normalize_type($type);
        $document = $this->wh_production_model->get($type, $id);
        if (!$document) {
            blank_page(_l('wh_wf_not_found'), 'danger');
        }

        $data['type']         = $type;
        $data['document']     = $document;
        $data['title']        = $document->code;
        $data['activity_log'] = $this->warehouse_model->wh_get_activity_log($id, $type == WH_PROD_EXPORT ? 'delivery' : 'receipt');
        if ($type == WH_PROD_EXPORT && wh_prod_status($document) != 'validated') {
            foreach ($document->items as &$line) {
                $line['available_now'] = $this->wh_production_model->get_available_quantity($line['commodity_code']);
            }
            unset($line);
            $data['document'] = $document;
        }
        $data['pending_operations'] = [];
        if (wh_prod_status($document) != 'validated') {
            $ids = array_column($document->items, 'commodity_code');
            $data['pending_operations'] = wh_get_pending_operations_for_items($ids, $type == WH_PROD_EXPORT ? 'delivery' : 'receipt', $id);
        }

        $this->load->view('production/view', $data);
    }

    public function confirm($type = WH_PROD_EXPORT, $id = '')
    {
        if (!wh_delivery_can('confirm')) {
            access_denied('warehouse_delivery');
        }
        $this->respond($this->wh_production_model->confirm(wh_prod_normalize_type($type), $id), $type, $id);
    }

    public function unconfirm($type = WH_PROD_EXPORT, $id = '')
    {
        if (!wh_delivery_can('confirm') && !wh_delivery_can('validate')) {
            access_denied('warehouse_delivery');
        }
        $this->respond($this->wh_production_model->unconfirm(wh_prod_normalize_type($type), $id), $type, $id);
    }

    public function validate($type = WH_PROD_EXPORT, $id = '')
    {
        if (!wh_delivery_can('validate')) {
            access_denied('warehouse_delivery');
        }
        $this->respond($this->wh_production_model->validate(wh_prod_normalize_type($type), $id), $type, $id);
    }

    public function delete($type = WH_PROD_EXPORT, $id = '')
    {
        if (!has_permission('warehouse', '', 'delete') && !is_admin()) {
            access_denied('warehouse');
        }
        $type   = wh_prod_normalize_type($type);
        $result = $this->wh_production_model->delete($type, $id);
        set_alert($result['success'] ? 'success' : 'warning', $result['message']);
        redirect(admin_url('warehouse/production/' . ($type == WH_PROD_EXPORT ? 'exports' : 'receptions')));
    }

    private function respond($result, $type, $id)
    {
        if ($this->input->is_ajax_request()) {
            echo json_encode($result);
            die;
        }
        set_alert($result['success'] ? 'success' : 'warning', $result['message']);
        redirect(admin_url('warehouse/production/view/' . wh_prod_normalize_type($type) . '/' . $id));
    }

    /**
     * PDF du bon d'exportation / de réception
     */
    public function pdf($type = WH_PROD_EXPORT, $id = '')
    {
        $this->require_view();
        $type = wh_prod_normalize_type($type);
        $html = $this->wh_production_model->get_pdf_html($type, $id);
        if ($html == '') {
            blank_page(_l('wh_wf_not_found'), 'danger');
        }

        try {
            $pdf = $this->warehouse_model->stock_export_pdf($html);
        } catch (Exception $e) {
            echo html_entity_decode($e->getMessage());
            die;
        }

        $output = 'D';
        if ($this->input->get('output_type')) {
            $output = $this->input->get('output_type');
        }
        if ($this->input->get('print')) {
            $output = 'I';
        }
        if (ob_get_length()) {
            ob_end_clean();
        }
        $document = $this->wh_production_model->get($type, $id);
        $pdf->Output(slug_it($document->code) . '.pdf', $output);
    }

    /**
     * Opérations non validées portant sur les articles saisis (ajax, tous les formulaires d'inventaire)
     * POST : commodity_ids[] ou newitems[..][commodity_code], exclude_kind (receipt|delivery), exclude_id
     */
    public function pending_operations()
    {
        $this->require_view();
        $operations = [];
        if ((int) get_option('wh_pending_operations_warning') === 1) {
            $post       = $this->input->post();
            $operations = wh_get_pending_operations_for_items(
                wh_extract_commodity_ids_from_post($post),
                $this->input->post('exclude_kind'),
                (int) $this->input->post('exclude_id')
            );
        }
        echo json_encode(['count' => count($operations), 'operations' => $operations]);
        die;
    }

    /**
     * Stock disponible d'un article dans le dépôt (ajax)
     */
    public function item_stock($commodity_id = 0)
    {
        $this->require_view();
        $item = $this->warehouse_model->get_commodity((int) $commodity_id);
        echo json_encode([
            'available' => $this->wh_production_model->get_available_quantity((int) $commodity_id),
            'unit'      => $item ? wh_get_unit_name($item->unit_id) : '',
        ]);
        die;
    }
}
