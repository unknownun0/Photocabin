<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    public function login($email, $password) {
        $user = $this->db->get_where('users', array('email' => $email))->row();
        if ($user && $user->status === 'active') {
            // Auto-migrate plaintext passwords on first login
            if (strpos($user->password, '$2y$') !== 0 &&
                strpos($user->password, '$2a$') !== 0 &&
                strpos($user->password, '$2b$') !== 0) {
                if ($password === $user->password) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $this->db->where('id', $user->id)->update('users', array('password' => $hash));
                    return $user;
                }
                return false;
            }
            if (password_verify($password, $user->password)) {
                return $user;
            }
        }
        return false;
    }

    public function get_user($id) {
        return $this->db->get_where('users', array('id' => $id))->row();
    }

    public function get_all_clients() {
        return $this->db->where('role', 'client')->order_by('name', 'ASC')->get('users')->result();
    }

    public function toggle_status($id) {
        $user = $this->get_user($id);
        if ($user) {
            $new = $user->status === 'active' ? 'inactive' : 'active';
            $this->db->where('id', $id)->update('users', array('status' => $new));
            return $new;
        }
        return false;
    }

    public function update_profile($id, $data) {
        return $this->db->where('id', $id)->update('users', $data);
    }

    public function email_exists($email) {
        return $this->db->where('email', $email)->count_all_results('users') > 0;
    }

    public function register($data) {
        return $this->db->insert('users', $data) ? $this->db->insert_id() : false;
    }

    public function get_by_verification($email, $code) {
        return $this->db->where('email', $email)
            ->where('verification_code', $code)
            ->where('is_verified', 0)
            ->get('users')->row();
    }

    public function verify($id) {
        return $this->db->where('id', $id)->update('users', array(
            'is_verified' => 1,
            'verification_code' => null
        ));
    }
}
