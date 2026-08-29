<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Data_closure_model extends App_Model
{
    private $protectedRoutes = [
        'invoice' => ['admin/invoices'],
        'estimate' => ['admin/estimates'],
        'proposal' => ['admin/proposals'],
        'purchase' => ['admin/purchase'],
        'goods_receipt' => ['admin/warehouse/manage_purchase', 'admin/warehouse/add_goods_receipt'],
        'goods_delivery' => ['admin/warehouse/manage_delivery', 'admin/warehouse/add_goods_delivery'],
        'inventory' => ['admin/warehouse'],
    ];

    public function get($id = '')
    {
        if ($id !== '') {
            return $this->db->where('id', $id)->get(db_prefix() . 'data_closures')->row();
        }

        return $this->db->order_by('active', 'DESC')->order_by('end_at', 'DESC')->get(db_prefix() . 'data_closures')->result_array();
    }

    public function add($data)
    {
        $insert = $this->formatData($data);
        $insert['created_by'] = get_staff_user_id();
        $insert['created_at'] = date('Y-m-d H:i:s');

        $this->db->insert(db_prefix() . 'data_closures', $insert);

        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->where('id', $id);
        $this->db->update(db_prefix() . 'data_closures', $this->formatData($data));

        return $this->db->affected_rows() > 0;
    }

    public function delete($id)
    {
        $this->db->where('id', $id);
        $this->db->delete(db_prefix() . 'data_closures');

        return $this->db->affected_rows() > 0;
    }

    public function get_closure_types()
    {
        return [
            'period' => _l('data_closure_type_period'),
            'invoice' => _l('invoice'),
            'estimate' => _l('estimate'),
            'proposal' => _l('proposal'),
            'purchase' => _l('purchase'),
            'goods_receipt' => _l('data_closure_goods_receipt'),
            'goods_delivery' => _l('data_closure_goods_delivery'),
            'inventory' => _l('data_closure_inventory'),
        ];
    }

    public function get_active_closure_for_request($uri, $post)
    {
        $matchedTypes = $this->matchedTypes($uri);
        if (empty($matchedTypes)) {
            return false;
        }

        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');

        $this->db->where('active', 1);
        $this->db->where('start_at <=', $now);
        $this->db->where('end_at >=', $now);
        $this->db->group_start();
        $this->db->where('closure_type', 'period');
        $this->db->or_where_in('closure_type', $matchedTypes);
        $this->db->group_end();
        $closures = $this->db->get(db_prefix() . 'data_closures')->result();

        foreach ($closures as $closure) {
            if ($closure->closure_type === 'period' && $this->isDateInsideClosure($this->extractBusinessDate($post, $today), $closure)) {
                return $closure;
            }

            if ($closure->closure_type !== 'period' && in_array($closure->closure_type, $matchedTypes, true)) {
                $recordId = $this->extractRecordId($uri, $post);
                if (empty($closure->rel_id) || (int) $closure->rel_id === (int) $recordId) {
                    return $closure;
                }
            }
        }

        return false;
    }

    private function formatData($data)
    {
        return [
            'name' => trim($data['name'] ?? ''),
            'closure_type' => $data['closure_type'] ?? 'period',
            'rel_type' => empty($data['rel_type']) ? null : $data['rel_type'],
            'rel_id' => empty($data['rel_id']) ? null : (int) $data['rel_id'],
            'date_from' => empty($data['date_from']) ? null : to_sql_date($data['date_from']),
            'date_to' => empty($data['date_to']) ? null : to_sql_date($data['date_to']),
            'start_at' => to_sql_date($data['start_at'], true),
            'end_at' => to_sql_date($data['end_at'], true),
            'reason' => $data['reason'] ?? null,
            'active' => isset($data['active']) ? 1 : 0,
        ];
    }

    private function matchedTypes($uri)
    {
        $types = [];
        foreach ($this->protectedRoutes as $type => $routes) {
            foreach ($routes as $route) {
                if (stripos($uri, $route) === 0) {
                    $types[] = $type;
                    break;
                }
            }
        }

        return array_unique($types);
    }

    private function isDateInsideClosure($date, $closure)
    {
        return (empty($closure->date_from) || $closure->date_from <= $date)
            && (empty($closure->date_to) || $closure->date_to >= $date);
    }

    private function extractBusinessDate($post, $default)
    {
        foreach (['date', 'invoicedate', 'estimate_date', 'proposal_date', 'datecreated', 'date_add', 'date_c'] as $key) {
            if (!empty($post[$key])) {
                return to_sql_date($post[$key]);
            }
        }

        return $default;
    }

    private function extractRecordId($uri, $post)
    {
        foreach (['id', 'invoiceid', 'estimateid', 'rel_id', 'pur_order_id', 'goods_receipt_id', 'goods_delivery_id'] as $key) {
            if (!empty($post[$key])) {
                return (int) $post[$key];
            }
        }

        $segments = explode('/', trim($uri, '/'));
        $last = end($segments);

        return is_numeric($last) ? (int) $last : 0;
    }
}
