<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Booking_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    public function create($data) {
        $this->db->insert('bookings', $data);
        return $this->db->insert_id();
    }

    public function get($id) {
        return $this->db->select('b.*, u.name as client_name, u.email as client_email')
            ->from('bookings b')
            ->join('users u', 'u.id = b.client_id')
            ->where('b.id', $id)
            ->get()->row();
    }

    public function get_client_bookings($client_id) {
        return $this->db->where('client_id', $client_id)->order_by('created_at', 'DESC')->get('bookings')->result();
    }

    public function get_all_bookings() {
        return $this->db->select('b.*, u.name as client_name, u.email as client_email')
            ->from('bookings b')
            ->join('users u', 'u.id = b.client_id')
            ->order_by('b.booking_date', 'ASC')
            ->get()->result();
    }

    public function get_approved_bookings() {
        return $this->db->select('b.*, u.name as client_name')
            ->from('bookings b')
            ->join('users u', 'u.id = b.client_id')
            ->where('b.booking_status', 'approved')
            ->order_by('b.booking_date', 'ASC')
            ->get()->result();
    }

    public function get_filtered_bookings($period) {
        switch ($period) {
            case 'today':
                $this->db->where('b.booking_date', 'CURDATE()', false);
                break;
            case 'week':
                $this->db->where('YEARWEEK(b.booking_date)', 'YEARWEEK(CURDATE())', false);
                break;
            case 'month':
                $this->db->where('MONTH(b.booking_date)', 'MONTH(CURDATE())', false);
                $this->db->where('YEAR(b.booking_date)', 'YEAR(CURDATE())', false);
                break;
            case 'year':
                $this->db->where('YEAR(b.booking_date)', 'YEAR(CURDATE())', false);
                break;
            default:
                $this->db->where('YEARWEEK(b.booking_date)', 'YEARWEEK(CURDATE())', false);
        }
        return $this->db->select('b.*, u.name as client_name, u.email as client_email')
            ->from('bookings b')
            ->join('users u', 'u.id = b.client_id')
            ->order_by('b.booking_date', 'ASC')
            ->get()->result();
    }

    public function get_calendar_events() {
        return $this->db->select("b.id, b.booking_date as start, b.start_time, b.end_time, b.booking_time, b.event as title, 
            b.place, b.details, b.package, b.booking_status, b.payment_status, b.payment_type,
            u.name as client_name, u.email as client_email")
            ->from('bookings b')
            ->join('users u', 'u.id = b.client_id')
            ->order_by('b.booking_date', 'ASC')
            ->get()->result();
    }

    public function approve($id) {
        return $this->db->where('id', $id)->update('bookings', array('booking_status' => 'approved'));
    }

    public function disapprove($id) {
        return $this->db->where('id', $id)->update('bookings', array('booking_status' => 'disapproved'));
    }

    public function reschedule($id, $date, $time, $end_time = null) {
        $data = array(
            'booking_date' => $date,
            'start_time' => $time,
            'booking_time' => $time
        );
        if ($end_time) $data['end_time'] = $end_time;
        return $this->db->where('id', $id)->update('bookings', $data);
    }

    public function update_payment($id, $data) {
        return $this->db->where('id', $id)->update('bookings', $data);
    }

    public function count_by_status($status) {
        return $this->db->where('booking_status', $status)->count_all_results('bookings');
    }

    public function count_confirmed_by_date($date) {
        return $this->db->where('booking_date', $date)
            ->where('booking_status', 'approved')
            ->where('payment_status', 'paid')
            ->count_all_results('bookings');
    }

    public function total_revenue() {
        return $this->db->select_sum('CASE WHEN payment_type = "half" THEN price * 0.5 ELSE price END', 'total')
            ->from('bookings')
            ->where('payment_status', 'paid')
            ->get()->row()->total ?? 0;
    }
}
