<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Payment_log_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    public function log($data) {
        $this->db->insert('payment_logs', $data);
        return $this->db->insert_id();
    }

    public function get_by_booking($booking_id) {
        return $this->db->where('booking_id', $booking_id)->order_by('created_at', 'DESC')->get('payment_logs')->result();
    }

    public function get_by_client($client_id) {
        return $this->db->where('client_id', $client_id)->order_by('created_at', 'DESC')->get('payment_logs')->result();
    }

    public function get_all() {
        return $this->db->select('pl.*, u.name as client_name, b.event as booking_event')
            ->from('payment_logs pl')
            ->join('users u', 'u.id = pl.client_id')
            ->join('bookings b', 'b.id = pl.booking_id')
            ->order_by('pl.created_at', 'DESC')
            ->get()->result();
    }
}
