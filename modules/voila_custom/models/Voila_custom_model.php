<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Voila_custom_model extends App_Model
{
    /* -----------------------------------------------------------------
     * Solde initial client
     * --------------------------------------------------------------- */

    public function get_opening_balance_payments($clientid)
    {
        $this->db->select(db_prefix() . 'voila_opening_balance_payments.*, ' . db_prefix() . 'payment_modes.name as paymentmode_name');
        $this->db->join(db_prefix() . 'payment_modes', db_prefix() . 'payment_modes.id = ' . db_prefix() . 'voila_opening_balance_payments.paymentmode', 'left');
        $this->db->where('clientid', $clientid);
        $this->db->order_by('date', 'asc');
        $this->db->order_by(db_prefix() . 'voila_opening_balance_payments.id', 'asc');

        return $this->db->get(db_prefix() . 'voila_opening_balance_payments')->result_array();
    }

    /**
     * Enregistre le solde initial (modifiable tant qu'aucun règlement n'a été saisi, ou par un administrateur)
     */
    public function save_opening_balance($clientid, $data)
    {
        $balance = voila_client_opening_balance($clientid);
        $amount  = round((float) str_replace([' ', ','], ['', '.'], $data['opening_balance']), 2);

        if ($amount < 0) {
            return ['success' => false, 'message' => _l('voila_opening_balance_negative')];
        }
        if ($balance['paid'] > 0 && !is_admin()) {
            return ['success' => false, 'message' => _l('voila_opening_balance_locked')];
        }
        if ($amount < $balance['paid']) {
            return ['success' => false, 'message' => _l('voila_opening_balance_lower_than_paid', app_format_money($balance['paid'], get_base_currency()))];
        }

        $this->db->where('userid', $clientid);
        $this->db->update(db_prefix() . 'clients', [
            'opening_balance'      => $amount,
            'opening_balance_date' => !empty($data['opening_balance_date']) ? to_sql_date($data['opening_balance_date']) : null,
            'opening_balance_note' => $data['opening_balance_note'] ?? null,
        ]);

        log_activity('Solde initial client mis à jour [Client ID: ' . $clientid . ', Montant: ' . $amount . ']');

        return ['success' => true, 'message' => _l('updated_successfully', _l('voila_opening_balance'))];
    }

    /**
     * Règlement du solde initial : décrémente jusqu'à 0
     */
    public function add_opening_balance_payment($clientid, $data)
    {
        $balance = voila_client_opening_balance($clientid);
        $amount  = round((float) str_replace([' ', ','], ['', '.'], $data['amount']), 2);

        if ($amount <= 0) {
            return ['success' => false, 'message' => _l('voila_payment_amount_invalid')];
        }
        if ($amount > $balance['remaining'] + 0.001) {
            return ['success' => false, 'message' => _l('voila_payment_amount_exceeds', app_format_money($balance['remaining'], get_base_currency()))];
        }

        $this->db->insert(db_prefix() . 'voila_opening_balance_payments', [
            'clientid'      => $clientid,
            'amount'        => $amount,
            'date'          => !empty($data['date']) ? to_sql_date($data['date']) : date('Y-m-d'),
            'paymentmode'   => $data['paymentmode'] ?? null,
            'transactionid' => $data['transactionid'] ?? null,
            'note'          => $data['note'] ?? null,
            'addedfrom'     => get_staff_user_id(),
            'datecreated'   => date('Y-m-d H:i:s'),
        ]);

        if (!$this->db->insert_id()) {
            return ['success' => false, 'message' => _l('voila_error')];
        }

        log_activity('Règlement du solde initial ajouté [Client ID: ' . $clientid . ', Montant: ' . $amount . ']');

        return ['success' => true, 'message' => _l('voila_payment_recorded')];
    }

    public function delete_opening_balance_payment($id)
    {
        $this->db->where('id', $id);
        $payment = $this->db->get(db_prefix() . 'voila_opening_balance_payments')->row();
        if (!$payment) {
            return false;
        }

        $this->db->where('id', $id);
        $this->db->delete(db_prefix() . 'voila_opening_balance_payments');

        log_activity('Règlement du solde initial supprimé [Client ID: ' . $payment->clientid . ', Montant: ' . $payment->amount . ']');

        return $payment;
    }

    /**
     * Liste des soldes initiaux (pour l'état global)
     */
    public function get_opening_balances($clientid = '')
    {
        $sql = 'SELECT c.userid, c.company, c.opening_balance, c.opening_balance_date,
                COALESCE((SELECT SUM(p.amount) FROM ' . db_prefix() . 'voila_opening_balance_payments p WHERE p.clientid = c.userid), 0) as paid
                FROM ' . db_prefix() . 'clients c
                WHERE c.opening_balance > 0';
        if ($clientid != '') {
            $sql .= ' AND c.userid = ' . (int) $clientid;
        }
        $sql .= ' ORDER BY c.company ASC';

        $rows = $this->db->query($sql)->result_array();
        foreach ($rows as &$row) {
            $row['remaining'] = max(0, round((float) $row['opening_balance'] - (float) $row['paid'], 2));
        }

        return $rows;
    }

    /* -----------------------------------------------------------------
     * Etat global des facturations / facturations BL avec règlements
     * --------------------------------------------------------------- */

    /**
     * @param array $filters document_type, from, to (Y-m-d), clientid, status (array), payment_state (paid|unpaid|partial)
     */
    public function get_global_state($filters)
    {
        $this->load->model('invoices_model');

        $document_type = voila_normalize_document_type($filters['document_type'] ?? 'invoice');

        $this->db->select(db_prefix() . 'invoices.id, ' . db_prefix() . 'invoices.number, ' . db_prefix() . 'invoices.prefix, ' . db_prefix() . 'invoices.number_format, ' . db_prefix() . 'invoices.date, ' . db_prefix() . 'invoices.duedate, ' . db_prefix() . 'invoices.status, ' . db_prefix() . 'invoices.subtotal, ' . db_prefix() . 'invoices.total_tax, ' . db_prefix() . 'invoices.total, ' . db_prefix() . 'invoices.discount_total, ' . db_prefix() . 'invoices.clientid, ' . db_prefix() . 'invoices.deleted_customer_name, ' . db_prefix() . 'currencies.name as currency_name, ' . get_sql_select_client_company());
        $this->db->from(db_prefix() . 'invoices');
        $this->db->join(db_prefix() . 'clients', db_prefix() . 'clients.userid = ' . db_prefix() . 'invoices.clientid', 'left');
        $this->db->join(db_prefix() . 'currencies', db_prefix() . 'currencies.id = ' . db_prefix() . 'invoices.currency', 'left');
        $this->db->where(db_prefix() . 'invoices.document_type', $document_type);
        $this->db->where(db_prefix() . 'invoices.status !=', Invoices_model::STATUS_DRAFT);

        if (empty($filters['include_cancelled'])) {
            $this->db->where(db_prefix() . 'invoices.status !=', Invoices_model::STATUS_CANCELLED);
        }
        if (!empty($filters['from'])) {
            $this->db->where(db_prefix() . 'invoices.date >=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $this->db->where(db_prefix() . 'invoices.date <=', $filters['to']);
        }
        if (!empty($filters['clientid'])) {
            $this->db->where(db_prefix() . 'invoices.clientid', (int) $filters['clientid']);
        }
        if (!empty($filters['status']) && is_array($filters['status'])) {
            $this->db->where_in(db_prefix() . 'invoices.status', array_map('intval', $filters['status']));
        }
        if (staff_cant('view', 'invoices')) {
            $this->db->where(get_invoices_where_sql_for_staff(get_staff_user_id()));
        }

        $this->db->order_by(db_prefix() . 'invoices.date', 'asc');
        $this->db->order_by(db_prefix() . 'invoices.number', 'asc');
        $invoices = $this->db->get()->result_array();

        $ids = array_column($invoices, 'id');

        // Règlements
        $payments_by_invoice = [];
        $credits_by_invoice  = [];
        if (count($ids) > 0) {
            $this->db->select(db_prefix() . 'invoicepaymentrecords.*, ' . db_prefix() . 'payment_modes.name as paymentmode_name');
            $this->db->from(db_prefix() . 'invoicepaymentrecords');
            $this->db->join(db_prefix() . 'payment_modes', db_prefix() . 'payment_modes.id = ' . db_prefix() . 'invoicepaymentrecords.paymentmode', 'left');
            $this->db->where_in('invoiceid', $ids);
            $this->db->order_by('date', 'asc');
            foreach ($this->db->get()->result_array() as $payment) {
                if (empty($payment['paymentmode_name'])) {
                    // passerelles de paiement en ligne : identifiant texte
                    $payment['paymentmode_name'] = $payment['paymentmode'];
                }
                $payments_by_invoice[$payment['invoiceid']][] = $payment;
            }

            // Avoirs appliqués
            $this->db->select('invoice_id, SUM(amount) as amount');
            $this->db->where_in('invoice_id', $ids);
            $this->db->group_by('invoice_id');
            foreach ($this->db->get(db_prefix() . 'credits')->result_array() as $credit) {
                $credits_by_invoice[$credit['invoice_id']] = (float) $credit['amount'];
            }
        }

        $totals = ['subtotal' => 0, 'total_tax' => 0, 'total' => 0, 'paid' => 0, 'credits' => 0, 'remaining' => 0, 'count' => 0];
        $rows   = [];
        foreach ($invoices as $invoice) {
            $payments = $payments_by_invoice[$invoice['id']] ?? [];
            $paid     = array_sum(array_map(function ($p) {
                return (float) $p['amount'];
            }, $payments));
            $credits   = $credits_by_invoice[$invoice['id']] ?? 0;
            $remaining = $invoice['status'] == Invoices_model::STATUS_CANCELLED ? 0 : max(0, round((float) $invoice['total'] - $paid - $credits, 2));

            $state = 'unpaid';
            if ($remaining <= 0) {
                $state = 'paid';
            } elseif ($paid + $credits > 0) {
                $state = 'partial';
            }

            if (!empty($filters['payment_state']) && $filters['payment_state'] != $state) {
                continue;
            }

            $invoice['formatted_number'] = format_invoice_number((object) array_merge($invoice, ['id' => $invoice['id']]));
            $invoice['company']          = !empty($invoice['company']) ? $invoice['company'] : $invoice['deleted_customer_name'];
            $invoice['payments']         = $payments;
            $invoice['paid']             = $paid;
            $invoice['credits']          = $credits;
            $invoice['remaining']        = $remaining;
            $invoice['payment_state']    = $state;
            $rows[]                      = $invoice;

            $totals['subtotal'] += (float) $invoice['subtotal'];
            $totals['total_tax'] += (float) $invoice['total_tax'];
            $totals['total'] += (float) $invoice['total'];
            $totals['paid'] += $paid;
            $totals['credits'] += $credits;
            $totals['remaining'] += $remaining;
            $totals['count']++;
        }

        // Synthèse par client
        $by_client = [];
        foreach ($rows as $row) {
            $key = $row['clientid'];
            if (!isset($by_client[$key])) {
                $by_client[$key] = ['company' => $row['company'], 'count' => 0, 'total' => 0, 'paid' => 0, 'remaining' => 0];
            }
            $by_client[$key]['count']++;
            $by_client[$key]['total'] += (float) $row['total'];
            $by_client[$key]['paid'] += $row['paid'] + $row['credits'];
            $by_client[$key]['remaining'] += $row['remaining'];
        }
        uasort($by_client, function ($a, $b) {
            return strcasecmp($a['company'], $b['company']);
        });

        return [
            'document_type' => $document_type,
            'filters'       => $filters,
            'rows'          => $rows,
            'totals'        => $totals,
            'by_client'     => $by_client,
            'currency'      => get_base_currency(),
        ];
    }
}
