<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {

    function __construct() {
        parent::__construct();
        $this->load->model('User_model');
    }

    public function login() {
        if ($this->session->userdata('logged_in')) {
            redirect($this->_dashboard());
        }

        $data['title'] = 'Login — The Photo Cabin';
        $data['css'] = 'home';
        $data['selected_package'] = $this->input->get('package');

        if ($this->input->post()) {
            $email    = $this->input->post('email');
            $password = $this->input->post('password');

            $user = $this->User_model->login($email, $password);
            if ($user) {
                if (!$user->is_verified) {
                    $data['error'] = 'Please verify your email first. <a href="'.site_url('verify?email='.$email).'" style="color:#e0b775;">Resend verification code</a>';
                } else {
                    $this->session->set_userdata(array(
                        'user_id'   => $user->id,
                        'name'      => $user->name,
                        'email'     => $user->email,
                        'role'      => $user->role,
                        'logged_in' => true,
                        'selected_package' => $this->input->get('package')
                    ));
                    $this->session->set_flashdata('success', 'Welcome back, ' . $user->name . '!');
                    redirect($this->_dashboard() . ($this->input->get('package') ? '?package=' . $this->input->get('package') : ''));
                }
            } else {
                $data['error'] = 'Invalid email or password.';
            }
        }

        $this->load->view('partials/header', $data);
        $this->load->view('login_view', $data);
        $this->load->view('partials/footer');
    }

    public function register() {
        if ($this->session->userdata('logged_in')) {
            redirect($this->_dashboard());
        }

        $data['title'] = 'Create Account — The Photo Cabin';
        $data['css'] = 'home';

        if ($this->input->post()) {
            $this->form_validation->set_rules('name', 'Full Name', 'required|min_length[2]');
            $this->form_validation->set_rules('email', 'Email', 'required|valid_email|callback_email_check');
            $this->form_validation->set_rules('password', 'Password', 'required|min_length[4]');
            $this->form_validation->set_rules('confirm_password', 'Confirm Password', 'required|matches[password]');

            if ($this->form_validation->run()) {
                $code = strtoupper(substr(md5(uniqid()), 0, 6));

                $user_data = array(
                    'name'              => $this->input->post('name'),
                    'email'             => $this->input->post('email'),
                    'password'          => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
                    'role'              => 'client',
                    'status'            => 'active',
                    'is_verified'       => 0,
                    'verification_code' => $code
                );

                $user_id = $this->User_model->register($user_data);
                if ($user_id) {
                    $this->_send_verification_email($this->input->post('email'), $code, $this->input->post('name'));
                    $this->session->set_flashdata('success', 'Account created! A verification code was sent to ' . $this->input->post('email') . '.');
                    redirect('verify?email=' . urlencode($this->input->post('email')));
                } else {
                    $data['error'] = 'Registration failed. Please try again.';
                }
            } else {
                $data['error'] = validation_errors();
            }
        }

        $this->load->view('partials/header', $data);
        $this->load->view('register_view', $data);
        $this->load->view('partials/footer');
    }

    public function verify() {
        if ($this->session->userdata('logged_in')) {
            redirect($this->_dashboard());
        }

        $email = $this->input->get('email') ?: $this->input->post('email');
        $data['email'] = $email;
        $data['title'] = 'Verify Account — The Photo Cabin';
        $data['css'] = 'home';

        if ($this->input->post()) {
            $code = $this->input->post('code');
            $user = $this->User_model->get_by_verification($email, $code);

            if ($user) {
                $this->User_model->verify($user->id);
                $this->session->set_userdata(array(
                    'user_id'   => $user->id,
                    'name'      => $user->name,
                    'email'     => $user->email,
                    'role'      => $user->role,
                    'logged_in' => true
                ));
                $this->session->set_flashdata('success', 'Email verified! Welcome, ' . $user->name . '!');
                redirect('client/dashboard');
            } else {
                $data['error'] = 'Invalid verification code. Please check and try again.';
            }
        }

        $this->load->view('partials/header', $data);
        $this->load->view('verify_view', $data);
        $this->load->view('partials/footer');
    }

    public function resend_code() {
        $email = $this->input->post('email');
        $user = $this->db->where('email', $email)->where('is_verified', 0)->get('users')->row();
        if ($user) {
            $code = strtoupper(substr(md5(uniqid()), 0, 6));
            $this->db->where('id', $user->id)->update('users', array('verification_code' => $code));
            $this->_send_verification_email($email, $code, $user->name);
            echo 'ok';
        } else {
            echo 'not_found';
        }
    }

    public function email_check($email) {
        if ($this->User_model->email_exists($email)) {
            $this->form_validation->set_message('email_check', 'This email is already registered.');
            return false;
        }
        return true;
    }

    public function logout() {
        $this->session->sess_destroy();
        redirect('login');
    }

    private function _send_verification_email($to, $code, $name) {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $this->config->item('smtp_host');
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->config->item('smtp_email');
            $mail->Password   = $this->config->item('smtp_password');
            $mail->SMTPSecure = $this->config->item('smtp_secure');
            $mail->Port       = $this->config->item('smtp_port');

            $mail->setFrom($this->config->item('smtp_email'), 'The Photo Cabin');
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = 'Verify your email — The Photo Cabin';
            $body = '
            <div style="background:#1e1d22;color:#fff;font-family:sans-serif;padding:30px;max-width:500px;margin:0 auto;border-radius:12px;border:1px solid #2d2c33;text-align:center;">
                <div style="font-size:40px;color:#e0b775;margin-bottom:15px;">📷</div>
                <h1 style="color:#e0b775;margin:5px 0;">Welcome, ' . $name . '!</h1>
                <p style="color:#9CA3AF;margin:15px 0;">Use this code to verify your email:</p>
                <div style="background:#2d2c33;border-radius:12px;padding:15px 30px;display:inline-block;margin:10px 0;">
                    <span style="font-size:32px;font-weight:bold;color:#e0b775;letter-spacing:6px;">' . $code . '</span>
                </div>
                <p style="color:#9CA3AF;font-size:12px;margin-top:15px;">Enter this code on the verification page to activate your account.</p>
                <hr style="border-color:#2d2c33;margin:20px 0;">
                <p style="color:#6B7280;font-size:11px;">If you did not create an account, please ignore this email.</p>
            </div>';
            $mail->Body = $body;
            $mail->AltBody = 'Your verification code is: ' . $code;

            $mail->send();
        } catch (Exception $e) {
            log_message('error', 'PHPMailer verify: ' . $mail->ErrorInfo);
        }
    }

    private function _dashboard() {
        $role = $this->session->userdata('role');
        if ($role === 'admin')  return 'admin/dashboard';
        if ($role === 'photo')  return 'photo/dashboard';
        return 'client/dashboard';
    }
}
