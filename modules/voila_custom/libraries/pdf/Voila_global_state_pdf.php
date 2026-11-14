<?php

defined('BASEPATH') or exit('No direct script access allowed');

include_once APPPATH . 'libraries/pdf/App_pdf.php';

/**
 * Etat global des facturations / facturations BL avec règlements (SARL VOILA)
 */
class Voila_global_state_pdf extends App_pdf
{
    protected $report;

    public function __construct($report)
    {
        $this->report = $report;

        parent::__construct();

        $this->SetTitle($report['title']);
    }

    public function get_format_array()
    {
        return ['orientation' => 'L', 'format' => 'A4'];
    }

    public function prepare()
    {
        $this->set_view_vars('report', $this->report);

        return $this->build();
    }

    protected function type()
    {
        return 'voila_global_state';
    }

    protected function file_path()
    {
        return module_dir_path(VOILA_CUSTOM_MODULE_NAME, 'views/reports/global_statepdf.php');
    }
}
