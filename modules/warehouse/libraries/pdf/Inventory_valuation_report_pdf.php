<?php

defined('BASEPATH') or exit('No direct script access allowed');

include_once APPPATH . 'libraries/pdf/App_pdf.php';

/**
 * Rapport d'évaluation des stocks - PDF détaillé (SARL VOILA)
 */
class Inventory_valuation_report_pdf extends App_pdf
{
    protected $report_data;

    public function __construct($report_data)
    {
        $report_data                              = hooks()->apply_filters('inventory_valuation_report_pdf_data', $report_data);
        $GLOBALS['inventory_valuation_report_pdf'] = $report_data;

        parent::__construct();

        $this->report_data = $report_data;
        $this->SetTitle(_l('inventory_valuation_report'));
    }

    /**
     * Toujours en A4 paysage (tableau large)
     */
    public function get_format_array()
    {
        return ['orientation' => 'L', 'format' => 'A4'];
    }

    public function prepare()
    {
        $this->set_view_vars('report_data', $this->report_data);

        return $this->build();
    }

    protected function type()
    {
        return 'inventory_valuation_report';
    }

    protected function file_path()
    {
        return APP_MODULES_PATH . '/warehouse/views/report/inventory_valuation_reportpdf.php';
    }
}
