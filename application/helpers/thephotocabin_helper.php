<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        $CI =& get_instance();
        return $CI->session->userdata('logged_in') === TRUE;
    }
}

if (!function_exists('get_user_role')) {
    function get_user_role() {
        $CI =& get_instance();
        return $CI->session->userdata('role');
    }
}

if (!function_exists('get_user_id')) {
    function get_user_id() {
        $CI =& get_instance();
        return $CI->session->userdata('user_id');
    }
}

if (!function_exists('is_admin')) {
    function is_admin() {
        return get_user_role() === 'admin';
    }
}

if (!function_exists('is_owner')) {
    function is_owner() {
        return get_user_role() === 'owner';
    }
}

if (!function_exists('is_customer')) {
    function is_customer() {
        return get_user_role() === 'customer';
    }
}

if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            redirect('auth/login');
        }
    }
}

if (!function_exists('require_role')) {
    function require_role($role) {
        require_login();
        if (get_user_role() !== $role) {
            show_error('You do not have permission to access this page.', 403);
        }
    }
}

if (!function_exists('get_status_badge')) {
    function get_status_badge($status) {
        $map = array(
            'pending'    => 'warning',
            'confirmed'  => 'success',
            'completed'  => 'info',
            'cancelled'  => 'danger',
            'active'     => 'success',
            'inactive'   => 'secondary',
            'paid'       => 'success',
            'refunded'   => 'warning',
            'failed'     => 'danger'
        );
        $class = isset($map[$status]) ? $map[$status] : 'secondary';
        return '<span class="badge bg-' . $class . '">' . ucfirst($status) . '</span>';
    }
}

if (!function_exists('format_currency')) {
    function format_currency($amount) {
        return '$' . number_format($amount, 2);
    }
}

if (!function_exists('time_slot')) {
    function time_slot($start, $end) {
        return date('h:i A', strtotime($start)) . ' - ' . date('h:i A', strtotime($end));
    }
}

if (!function_exists('generate_booking_number')) {
    function generate_booking_number() {
        return 'TPC-' . strtoupper(uniqid());
    }
}

if (!function_exists('truncate_text')) {
    function truncate_text($text, $limit = 100) {
        if (strlen($text) > $limit) {
            return substr($text, 0, $limit) . '...';
        }
        return $text;
    }
}

if (!function_exists('get_avatar')) {
    function get_avatar($image = null) {
        if ($image && file_exists(FCPATH . 'assets/images/profiles/' . $image)) {
            return base_url('assets/images/profiles/' . $image);
        }
        return base_url('assets/images/default-avatar.png');
    }
}

if (!function_exists('get_studio_image')) {
    function get_studio_image($image = null) {
        if ($image && file_exists(FCPATH . 'assets/images/studios/' . $image)) {
            return base_url('assets/images/studios/' . $image);
        }
        return base_url('assets/images/default-studio.jpg');
    }
}

if (!function_exists('count_days')) {
    function count_days($from, $to) {
        $start = new DateTime($from);
        $end = new DateTime($to);
        return $start->diff($end)->days;
    }
}
