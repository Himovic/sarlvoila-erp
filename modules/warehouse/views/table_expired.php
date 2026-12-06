<?php

defined('BASEPATH') or exit('No direct script access allowed');


$aColumns = [
    
    'warehouse_id',
    'commodity_id',
    'inventory_number',
    'expiry_date',
    'lot_number',
    
    ];
$sIndexColumn = 'id';
$sTable       = db_prefix().'inventory_manage';



$join =[];
$where = [];


$warehouse_id = $this->ci->input->post('warehouse_id1');
$commodity_id = $this->ci->input->post('commodity_id1'); 
$expiry_date = $this->ci->input->post('expiry_date1'); 



if(isset($commodity_id)){

        $where_commodity = ' AND commodity_id = "'.$commodity_id.'"';
        array_push($where, $where_commodity);
}

$current_day = date('Y-m-d');
$where_inventory = ' AND '.db_prefix().'inventory_manage.expiry_date < "'.$current_day.'"';
array_push($where, $where_inventory);



// SARL VOILA : visibilité des articles par rôle
if (function_exists('voila_items_group_where_sql')) {
    $voila_items_where = voila_items_group_where_sql('group_id', 'AND ');
    if ($voila_items_where !== '') {
        $where[] = 'AND ' . db_prefix() . 'inventory_manage.commodity_id IN (SELECT id FROM ' . db_prefix() . 'items WHERE 1=1 ' . $voila_items_where . ')';
    }
}

$result  = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, ['id','date_manufacture',
    'expiry_date',]);


$output  = $result['output'];
$rResult = $result['rResult'];



    foreach ($rResult as $aRow) {
        $row = [];
        $row[] = $aRow['id'];
        $row[] = get_commodity_name($aRow['commodity_id'])->description;
        $row[] = _d($aRow['expiry_date']);
        $row[] = ($aRow['lot_number']);
        $row[] = $aRow['inventory_number'];
     
    $output['aaData'][] = $row;

    }

