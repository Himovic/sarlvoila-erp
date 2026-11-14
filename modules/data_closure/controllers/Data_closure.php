<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Data_closure extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (!is_admin()) {
            access_denied('data_closure');
        }
        $this->load->model('data_closure_model');
    }

    public function index()
    {
        $data['closures'] = $this->data_closure_model->get();
        $data['types'] = $this->data_closure_model->get_closure_types();
        $data['title'] = _l('data_closure');
        $this->load->view('manage', $data);
    }

    public function closure($id = '')
    {
        if ($this->input->post()) {
            if ($id === '') {
                $id = $this->data_closure_model->add($this->input->post());
                set_alert('success', _l('added_successfully', _l('data_closure')));
            } else {
                $this->data_closure_model->update($id, $this->input->post());
                set_alert('success', _l('updated_successfully', _l('data_closure')));
            }
            redirect(admin_url('data_closure'));
        }

        $data['closure'] = $id === '' ? null : $this->data_closure_model->get($id);
        $data['types'] = $this->data_closure_model->get_closure_types();
        $data['title'] = $id === '' ? _l('data_closure_add') : _l('data_closure_edit');
        $this->load->view('closure', $data);
    }

    public function delete($id)
    {
        $this->data_closure_model->delete($id);
        set_alert('success', _l('deleted', _l('data_closure')));
        redirect(admin_url('data_closure'));
    }
}
