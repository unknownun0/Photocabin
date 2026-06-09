<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Photo extends CI_Controller {

    function __construct() {
        parent::__construct();
        if (!$this->session->userdata('logged_in') || $this->session->userdata('role') !== 'photo') {
            redirect('login');
        }
    }

    public function dashboard() {
        $data['title'] = 'Photo Dashboard — The Photo Cabin';
        $data['events'] = $this->Booking_model->get_calendar_events();
        $data['bookings'] = $this->Booking_model->get_approved_bookings();

        $this->load->view('partials/header', $data);
        $this->load->view('photo_dashboard', $data);
        $this->load->view('partials/footer');
    }
}
