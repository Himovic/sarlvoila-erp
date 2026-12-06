<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * SARL VOILA - Mouvements internes avec le département production
 *  - Exportation (inventaire -> production) : tblgoods_delivery (production_flow = 1)
 *  - Réception   (production -> inventaire) : tblgoods_receipt  (production_flow = 1)
 * Workflow : Brouillon -> Confirmé -> Validé. Le stock n'est modifié qu'à la validation.
 */
class Wh_production_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('warehouse/warehouse_model');
    }

    /**
     * Document + lignes
     */
    public function get($type, $id)
    {
        $config = wh_prod_type_config($type);

        $this->db->where('id', (int) $id);
        $this->db->where('production_flow', 1);
        $document = $this->db->get($config['table'])->row();
        if (!$document) {
            return false;
        }

        $this->db->select('d.*, i.commodity_code as item_code, i.description as item_name, i.group_id, u.unit_name');
        $this->db->from($config['detail'] . ' d');
        $this->db->join(db_prefix() . 'items i', 'i.id = d.commodity_code', 'left');
        $this->db->join(db_prefix() . 'ware_unit_type u', 'u.unit_type_id = d.unit_id', 'left');
        $this->db->where('d.' . $config['fk'], (int) $id);
        $this->db->order_by('d.id', 'asc');
        $document->items = $this->db->get()->result_array();

        $document->code = $document->{$config['code_column']};
        $document->type = $type;
        $document->department_name = $type == WH_PROD_RECEPTION ? $document->deliver_name : $document->to_;
        $document->responsible_id = $type == WH_PROD_RECEPTION ? $document->buyer_id : $document->staff_id;

        return $document;
    }

    /**
     * Quantité disponible d'un article dans le dépôt
     */
    public function get_available_quantity($commodity_id, $warehouse_id = null)
    {
        $warehouse_id = $warehouse_id ? (int) $warehouse_id : wh_default_warehouse_id();
        $this->db->select_sum('inventory_number');
        $this->db->where('commodity_id', (int) $commodity_id);
        if ($warehouse_id > 0) {
            $this->db->where('warehouse_id', $warehouse_id);
        }
        $row = $this->db->get(db_prefix() . 'inventory_manage')->row();

        return $row ? (float) $row->inventory_number : 0;
    }

    /**
     * Articles proposés dans les formulaires (selon le rôle de l'utilisateur)
     */
    public function get_items_for_select()
    {
        $this->db->select(db_prefix() . 'items.id, ' . db_prefix() . 'items.commodity_code, ' . db_prefix() . 'items.description, ' . db_prefix() . 'items.unit_id, ' . db_prefix() . 'items.group_id, ' . db_prefix() . 'items_groups.name as group_name, ' . db_prefix() . 'ware_unit_type.unit_name');
        $this->db->from(db_prefix() . 'items');
        $this->db->join(db_prefix() . 'items_groups', db_prefix() . 'items_groups.id = ' . db_prefix() . 'items.group_id', 'left');
        $this->db->join(db_prefix() . 'ware_unit_type', db_prefix() . 'ware_unit_type.unit_type_id = ' . db_prefix() . 'items.unit_id', 'left');
        $this->db->where(db_prefix() . 'items.active', 1);
        $this->db->where('(' . db_prefix() . 'items.parent_id IS NULL OR ' . db_prefix() . 'items.parent_id = 0)');
        if (function_exists('voila_db_where_allowed_item_groups')) {
            voila_db_where_allowed_item_groups(db_prefix() . 'items.group_id');
        }
        $this->db->order_by(db_prefix() . 'items_groups.name', 'asc');
        $this->db->order_by(db_prefix() . 'items.commodity_code', 'asc');
        $items = $this->db->get()->result_array();

        $grouped = [];
        foreach ($items as $item) {
            $group = $item['group_name'] != '' ? $item['group_name'] : '-';
            $grouped[$group][] = $item;
        }

        return $grouped;
    }

    /**
     * Lignes valides envoyées par le formulaire
     */
    private function clean_lines($lines)
    {
        $clean = [];
        foreach ((array) $lines as $line) {
            $commodity_id = isset($line['commodity_code']) ? (int) $line['commodity_code'] : 0;
            $quantity     = isset($line['quantities']) ? (float) str_replace(',', '.', $line['quantities']) : 0;
            if ($commodity_id <= 0 || $quantity <= 0) {
                continue;
            }
            $item = $this->warehouse_model->get_commodity($commodity_id);
            if (!$item) {
                continue;
            }
            if (function_exists('voila_item_group_allowed') && !voila_item_group_allowed($item->group_id)) {
                continue;
            }
            $clean[] = [
                'item'     => $item,
                'quantity' => $quantity,
                'note'     => isset($line['note']) ? trim($line['note']) : '',
            ];
        }

        return $clean;
    }

    /**
     * Création / modification (uniquement au statut Brouillon)
     * @return array ['success' => bool, 'id' => int, 'message' => string]
     */
    public function save($type, $data, $id = null)
    {
        $type   = wh_prod_normalize_type($type);
        $config = wh_prod_type_config($type);
        $lines  = $this->clean_lines(isset($data['items']) ? $data['items'] : []);

        if (count($lines) == 0) {
            return ['success' => false, 'message' => _l('wh_prod_no_items')];
        }

        if ($id) {
            $existing = $this->get($type, $id);
            if (!$existing) {
                return ['success' => false, 'message' => _l('wh_wf_not_found')];
            }
            if (wh_prod_status($existing) != 'draft') {
                return ['success' => false, 'message' => _l('wh_prod_only_draft_editable')];
            }
        }

        $warehouse_id = wh_default_warehouse_id();
        $date         = !empty($data['date_add']) ? to_sql_date($data['date_add']) : date('Y-m-d');
        if (!$date) {
            $date = date('Y-m-d');
        }
        $department  = isset($data['department_name']) && trim($data['department_name']) != '' ? trim($data['department_name']) : get_option('wh_prod_department_name');
        $responsible = isset($data['responsible_id']) && (int) $data['responsible_id'] > 0 ? (int) $data['responsible_id'] : get_staff_user_id();
        $description = isset($data['description']) ? $data['description'] : '';

        $total = 0;
        foreach ($lines as $line) {
            $total += $line['quantity'] * (float) $line['item']->purchase_price;
        }

        if ($type == WH_PROD_EXPORT) {
            $header = [
                'date_c'          => $date,
                'date_add'        => $date,
                'to_'             => $department,
                'staff_id'        => $responsible,
                'requester'       => $responsible,
                'description'     => $description,
                'warehouse_id'    => $warehouse_id,
                'total_money'     => $total,
                'total_discount'  => 0,
                'after_discount'  => $total,
                'sub_total'       => $total,
            ];
        } else {
            $header = [
                'date_c'             => $date,
                'date_add'           => $date,
                'deliver_name'       => $department,
                'buyer_id'           => $responsible,
                'requester'          => $responsible,
                'description'        => $description,
                'warehouse_id'       => $warehouse_id,
                'total_tax_money'    => 0,
                'total_goods_money'  => $total,
                'value_of_inventory' => $total,
                'total_money'        => $total,
            ];
        }

        $this->db->trans_start();

        if ($id) {
            $this->db->where('id', (int) $id);
            $this->db->update($config['table'], $header);
            $this->db->where($config['fk'], (int) $id);
            $this->db->delete($config['detail']);
            $document_id = (int) $id;
        } else {
            $header['production_flow'] = 1;
            $header['approval']        = 0;
            $header['wf_confirmed']    = 0;
            $header['addedfrom']       = get_staff_user_id();
            $header[$config['code_column']] = wh_prod_preview_number($type);
            $this->db->insert($config['table'], $header);
            $document_id = (int) $this->db->insert_id();
        }

        foreach ($lines as $line) {
            $item  = $line['item'];
            $price = (float) $item->purchase_price;
            $money = $price * $line['quantity'];
            if ($type == WH_PROD_EXPORT) {
                $detail = [
                    'goods_delivery_id'    => $document_id,
                    'commodity_code'       => $item->id,
                    'commodity_name'       => $item->description,
                    'warehouse_id'         => $warehouse_id,
                    'unit_id'              => $item->unit_id,
                    'quantities'           => $line['quantity'],
                    'unit_price'           => $price,
                    'total_money'          => $money,
                    'total_after_discount' => $money,
                    'sub_total'            => $money,
                    'discount'             => 0,
                    'discount_money'       => 0,
                    'available_quantity'   => $this->get_available_quantity($item->id, $warehouse_id),
                    'note'                 => $line['note'],
                ];
            } else {
                $detail = [
                    'goods_receipt_id' => $document_id,
                    'commodity_code'   => $item->id,
                    'commodity_name'   => $item->description,
                    'warehouse_id'     => $warehouse_id,
                    'unit_id'          => $item->unit_id,
                    'quantities'       => $line['quantity'],
                    'unit_price'       => $price,
                    'tax_money'        => 0,
                    'goods_money'      => $money,
                    'sub_total'        => $money,
                    'lot_number'       => '',
                    'expiry_date'      => null,
                    'date_manufacture' => null,
                    'note'             => $line['note'],
                ];
            }
            $this->db->insert($config['detail'], $detail);
        }

        if (!$id) {
            wh_prod_assign_number($type, $document_id);
            $this->warehouse_model->log_wh_activity($document_id, $type == WH_PROD_EXPORT ? 'delivery' : 'receipt', _l('wh_prod_log_created'));
        }

        $this->db->trans_complete();

        return [
            'success' => $this->db->trans_status() !== false,
            'id'      => $document_id,
            'message' => $id ? _l('updated_successfully') : _l('added_successfully'),
        ];
    }

    /**
     * Étape 1 : confirmer
     */
    public function confirm($type, $id)
    {
        $document = $this->get($type, $id);
        if (!$document) {
            return ['success' => false, 'message' => _l('wh_wf_not_found')];
        }
        if (wh_prod_status($document) != 'draft') {
            return ['success' => false, 'message' => _l('wh_prod_must_be_draft')];
        }
        if (count($document->items) == 0) {
            return ['success' => false, 'message' => _l('wh_prod_no_items')];
        }

        $config = wh_prod_type_config($type);
        $this->db->where('id', (int) $id);
        $this->db->update($config['table'], [
            'wf_confirmed'    => 1,
            'wf_confirmed_by' => get_staff_user_id(),
            'wf_confirmed_at' => date('Y-m-d H:i:s'),
        ]);
        $this->warehouse_model->log_wh_activity($id, $type == WH_PROD_EXPORT ? 'delivery' : 'receipt', _l('wh_prod_log_confirmed'));

        $validators = wh_get_staff_ids_with_capabilities(WH_VOILA_DELIVERY_FEATURE, ['wh_delivery_validate']);
        wh_voila_notify_staff($validators, 'wh_prod_notification_confirmed', 'warehouse/production/view/' . $type . '/' . $id, [$document->code]);

        return ['success' => true, 'message' => _l('wh_prod_confirmed_successfully')];
    }

    /**
     * Retour au brouillon
     */
    public function unconfirm($type, $id)
    {
        $document = $this->get($type, $id);
        if (!$document || wh_prod_status($document) != 'confirmed') {
            return ['success' => false, 'message' => _l('wh_prod_must_be_confirmed')];
        }

        $config = wh_prod_type_config($type);
        $this->db->where('id', (int) $id);
        $this->db->update($config['table'], [
            'wf_confirmed'    => 0,
            'wf_confirmed_by' => null,
            'wf_confirmed_at' => null,
        ]);
        $this->warehouse_model->log_wh_activity($id, $type == WH_PROD_EXPORT ? 'delivery' : 'receipt', _l('wh_prod_log_unconfirmed'));

        return ['success' => true, 'message' => _l('wh_wf_unconfirmed_successfully')];
    }

    /**
     * Étape 2 : validation définitive => mouvement de stock
     */
    public function validate($type, $id)
    {
        $document = $this->get($type, $id);
        if (!$document) {
            return ['success' => false, 'message' => _l('wh_wf_not_found')];
        }
        if (wh_prod_status($document) != 'confirmed') {
            return ['success' => false, 'message' => _l('wh_prod_must_be_confirmed')];
        }

        if ($type == WH_PROD_EXPORT) {
            $check = $this->warehouse_model->wh_check_delivery_stock($id);
            if (!$check['ok']) {
                return ['success' => false, 'message' => $check['message']];
            }
            // sortie du stock (renseigne aussi wf_validated_by / wf_validated_at)
            $this->warehouse_model->update_approve_request($id, 2, 1);
        } else {
            $this->db->where('id', (int) $id);
            $this->db->update(db_prefix() . 'goods_receipt', [
                'wf_validated_by' => get_staff_user_id(),
                'wf_validated_at' => date('Y-m-d H:i:s'),
            ]);
            // entrée en stock
            $this->warehouse_model->update_approve_request($id, 1, 1);
        }

        $this->warehouse_model->log_wh_activity($id, $type == WH_PROD_EXPORT ? 'delivery' : 'receipt', _l('wh_prod_log_validated'));

        $notify = array_filter([(int) $document->addedfrom, (int) $document->wf_confirmed_by]);
        wh_voila_notify_staff(array_unique($notify), 'wh_prod_notification_validated', 'warehouse/production/view/' . $type . '/' . $id, [$document->code]);

        return ['success' => true, 'message' => $type == WH_PROD_EXPORT ? _l('wh_prod_export_validated_successfully') : _l('wh_prod_reception_validated_successfully')];
    }

    /**
     * Suppression (document non validé uniquement)
     */
    public function delete($type, $id)
    {
        $document = $this->get($type, $id);
        if (!$document) {
            return ['success' => false, 'message' => _l('wh_wf_not_found')];
        }
        if ((int) $document->approval === 1) {
            return ['success' => false, 'message' => _l('wh_prod_cannot_delete_validated')];
        }

        $config = wh_prod_type_config($type);
        $this->db->where($config['fk'], (int) $id);
        $this->db->delete($config['detail']);
        $this->db->where('id', (int) $id);
        $this->db->delete($config['table']);

        return ['success' => true, 'message' => _l('deleted', _l($type == WH_PROD_EXPORT ? 'wh_prod_export_short' : 'wh_prod_reception_short'))];
    }

    /**
     * Données du PDF
     */
    public function get_pdf_html($type, $id)
    {
        $document = $this->get($type, $id);
        if (!$document) {
            return '';
        }

        return $this->load->view('warehouse/production/production_pdf', ['document' => $document, 'type' => $type], true);
    }
}
