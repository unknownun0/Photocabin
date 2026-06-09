<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Client extends CI_Controller {

    function __construct() {
        parent::__construct();
        if (!$this->session->userdata('logged_in') || $this->session->userdata('role') !== 'client') {
            redirect('login');
        }
        $this->load->model('Booking_model');
    }

    public function dashboard() {
        $user_id = $this->session->userdata('user_id');
        $data['title'] = 'Client Dashboard — The Photo Cabin';
        $data['bookings'] = $this->Booking_model->get_client_bookings($user_id);
        $allEvents = $this->Booking_model->get_calendar_events();
        $data['all_events'] = $allEvents;

        // Build confirmed count per date (approved + paid, for 3-per-day limit)
        $confirmedCounts = [];
        foreach ($allEvents as $e) {
            if ($e->booking_status === 'approved' && $e->payment_status === 'paid') {
                if (!isset($confirmedCounts[$e->start])) $confirmedCounts[$e->start] = 0;
                $confirmedCounts[$e->start]++;
            }
        }
        $data['confirmed_counts'] = $confirmedCounts;

        $data['user'] = $this->User_model->get_user($user_id);
        $data['admin_id'] = 1;
        $data['css'] = 'client';

        $month = $this->input->get('month') ?: date('m');
        $year  = $this->input->get('year') ?: date('Y');
        $data['cal_month'] = str_pad($month, 2, '0', STR_PAD_LEFT);
        $data['cal_year']  = $year;

        // Also check for flash errors (e.g. booking limit reached)
        if ($this->session->flashdata('error')) {
            $data['error'] = $this->session->flashdata('error');
        }

        $this->load->view('partials/header', $data);
        $this->load->view('client_dashboard', $data);
        $this->load->view('partials/footer');
    }

    public function save_booking() {
        $this->form_validation->set_rules('place', 'Place', 'required');
        $this->form_validation->set_rules('booking_date', 'Date', 'required');
        $this->form_validation->set_rules('start_time', 'Start Time', 'required');
        $this->form_validation->set_rules('end_time', 'End Time', 'required');
        $this->form_validation->set_rules('event', 'Event', 'required');
        $this->form_validation->set_rules('package', 'Package', 'required');
        $this->form_validation->set_rules('payment_method', 'Payment Method', 'required');
        $this->form_validation->set_rules('client_name', 'Client Name', 'required');

        if ($this->form_validation->run()) {
            $bookingDate = $this->input->post('booking_date');
            // Enforce 3-confirmed-bookings-per-day limit (approved + paid)
            $confirmedCount = $this->Booking_model->count_confirmed_by_date($bookingDate);
            if ($confirmedCount >= 3) {
                $this->session->set_flashdata('error', 'Sorry, this date is already fully booked (3 booking limit reached). Please choose another date.');
                redirect('client/dashboard');
                return;
            }
            $start = $this->input->post('start_time');
            $end   = $this->input->post('end_time');
            $data = array(
                'client_id'      => $this->session->userdata('user_id'),
                'client_name'    => $this->input->post('client_name'),
                'place'          => $this->input->post('place'),
                'house_no'       => $this->input->post('house_no'),
                'house_details'  => $this->input->post('house_details'),
                'booking_date'   => $this->input->post('booking_date'),
                'start_time'     => $start,
                'end_time'       => $end,
                'booking_time'   => $start,
                'event'          => $this->input->post('event'),
                'details'        => $this->input->post('details'),
                'package'        => $this->input->post('package'),
                'print_capacity' => $this->input->post('print_capacity'),
                'payment_method' => $this->input->post('payment_method'),
                'payment_type'   => $this->input->post('payment_type') ?: 'full',
                'payment_status' => 'unpaid',
                'booking_status' => 'pending'
            );
            $booking_id = $this->Booking_model->create($data);

            $client_name = $this->session->userdata('name');
            $this->_notify_admin_new_booking($booking_id, $data, $client_name);

            $this->session->set_flashdata('success', 'Booking submitted! Wait for admin approval.');
            redirect('client/dashboard');
        }

        $this->dashboard();
    }

    public function pay($id) {
        $type = $this->input->post('payment_type');
        $method = $this->input->post('payment_method');
        $amount = $this->input->post('amount');
        $email  = $this->input->post('receipt_email');

        $update = array(
            'payment_type'   => $type,
            'payment_method' => $method,
            'payment_status' => 'pending'
        );

        // Handle GCash screenshot upload
        if (!empty($_FILES['payment_proof']['name'])) {
            $config['upload_path']   = './uploads/payments/';
            $config['allowed_types'] = 'jpg|jpeg|png|gif';
            $config['max_size']      = 2048;
            $config['encrypt_name']  = true;

            if (!is_dir($config['upload_path'])) {
                mkdir($config['upload_path'], 0777, true);
            }

            $this->load->library('upload', $config);
            if ($this->upload->do_upload('payment_proof')) {
                $data = $this->upload->data();
                $update['payment_proof'] = 'uploads/payments/' . $data['file_name'];
            }
        }

        $this->Booking_model->update_payment($id, $update);

        // Log payment
        $logData = array(
            'booking_id'     => $id,
            'client_id'      => $this->session->userdata('user_id'),
            'amount'         => $amount ?: 0,
            'payment_method' => $method,
            'payment_type'   => $type,
            'payment_proof'  => isset($update['payment_proof']) ? $update['payment_proof'] : null,
            'receipt_email'  => $email,
            'status'         => 'pending'
        );
        $this->Payment_log_model->log($logData);

        $this->session->set_flashdata('success', 'Payment submitted! Waiting for admin confirmation.');
        redirect('client/dashboard');
    }

    private function _get_admin_email() {
        $admin = $this->db->where('role', 'admin')->get('users')->row();
        return $admin ? $admin->email : 'admin@gmail.com';
    }

    private function _send_receipt($to, $booking, $amount, $type) {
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
            $mail->Subject = 'Payment Receipt — The Photo Cabin';
            $body = '
            <div style="background:#1e1d22;color:#fff;font-family:sans-serif;padding:30px;max-width:600px;margin:0 auto;border-radius:12px;border:1px solid #2d2c33;">
                <div style="text-align:center;margin-bottom:25px;">
                    <div style="font-size:40px;color:#e0b775;">📷</div>
                    <h1 style="color:#e0b775;margin:5px 0 0;">The Photo Cabin</h1>
                    <p style="color:#9CA3AF;">Payment Receipt</p>
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:14px;">
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Booking ID</td><td style="padding:8px 0;text-align:right;color:#fff;">#' . $booking->id . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Event</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->event . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Date</td><td style="padding:8px 0;text-align:right;color:#fff;">' . date('M d, Y', strtotime($booking->booking_date)) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Time</td><td style="padding:8px 0;text-align:right;color:#fff;">' . date('h:i A', strtotime($booking->start_time ?? $booking->booking_time)) . ' — ' . date('h:i A', strtotime($booking->end_time)) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Package</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->package . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Payment Method</td><td style="padding:8px 0;text-align:right;color:#fff;">' . ucfirst($this->input->post('payment_method')) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Payment Type</td><td style="padding:8px 0;text-align:right;color:#fff;">' . ucfirst($type) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Amount Paid</td><td style="padding:8px 0;text-align:right;color:#22c55e;font-size:18px;font-weight:bold;">$' . number_format($amount, 2) . '</td></tr>
                </table>
                <hr style="border-color:#2d2c33;margin:20px 0;">
                <p style="color:#9CA3AF;font-size:12px;text-align:center;">Thank you for choosing The Photo Cabin!<br>If you have any questions, reply to this email or chat with us on your dashboard.</p>
            </div>';
            $mail->Body = $body;
            $mail->AltBody = strip_tags(str_replace(['</td>','</tr>','<br>'],["\t","\n","\n"],$body));

            $mail->send();
        } catch (Exception $e) {
            log_message('error', 'PHPMailer: ' . $mail->ErrorInfo);
        }
    }

    private function _notify_admin_new_booking($booking_id, $data, $client_name) {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $this->config->item('smtp_host');
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->config->item('smtp_email');
            $mail->Password   = $this->config->item('smtp_password');
            $mail->SMTPSecure = $this->config->item('smtp_secure');
            $mail->Port       = $this->config->item('smtp_port');

            $admin_email = $this->db->where('role', 'admin')->get('users')->row()->email ?? $this->config->item('smtp_email');
            $mail->setFrom($this->config->item('smtp_email'), 'The Photo Cabin');
            $mail->addAddress($admin_email);

            $mail->isHTML(true);
            $mail->Subject = 'New Booking #' . $booking_id . ' — Pending Approval';
            $body = '
            <div style="background:#1e1d22;color:#fff;font-family:sans-serif;padding:30px;max-width:600px;margin:0 auto;border-radius:12px;border:1px solid #2d2c33;">
                <div style="text-align:center;margin-bottom:25px;">
                    <div style="font-size:40px;color:#e0b775;">📷</div>
                    <h1 style="color:#e0b775;margin:5px 0;">New Booking Request</h1>
                    <p style="color:#f87171;font-weight:bold;">Pending Approval</p>
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:14px;">
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Booking ID</td><td style="padding:8px 0;text-align:right;color:#fff;">#' . $booking_id . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Client</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $client_name . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Event</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $data['event'] . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Date</td><td style="padding:8px 0;text-align:right;color:#fff;">' . date('M d, Y', strtotime($data['booking_date'])) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Time</td><td style="padding:8px 0;text-align:right;color:#fff;">' . date('h:i A', strtotime($data['booking_time'])) . ' — ' . date('h:i A', strtotime($data['end_time'])) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Place</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $data['place'] . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Package</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $data['package'] . '</td></tr>
                </table>
                <hr style="border-color:#2d2c33;margin:20px 0;">
                <p style="text-align:center;"><a href="http://localhost/Photocabin/index.php/admin/dashboard?tab=history" style="background:#e0b775;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;">Review in Dashboard</a></p>
                <p style="color:#9CA3AF;font-size:12px;text-align:center;margin-top:15px;">Log in to your admin panel to approve or disapprove this booking.</p>
            </div>';
            $mail->Body = $body;
            $mail->AltBody = 'New booking #' . $booking_id . ' from ' . $client_name . '. Log in to review.';

            $mail->send();
        } catch (Exception $e) {
            log_message('error', 'PHPMailer new booking: ' . $mail->ErrorInfo);
        }
    }

    public function update_profile() {
        $data = array(
            'name'  => $this->input->post('name'),
            'email' => $this->input->post('email')
        );
        $this->User_model->update_profile($this->session->userdata('user_id'), $data);
        $this->session->set_userdata('name', $data['name']);
        $this->session->set_userdata('email', $data['email']);
        $this->session->set_flashdata('success', 'Profile updated.');
        redirect('client/dashboard');
    }

    // --- QR Code for GCash Payment ---

    public function qr_payment() {
        $amount = $this->input->get('amount') ?: 0;
        $data = "GCash Pay\nAccount: 09624238760\nThe Photo Cabin\nAmount: &#8369;" . number_format($amount, 2);

        $qr = new chillerlan\QRCode\QRCode();
        header('Content-Type: image/png');
        echo $qr->render($data);
    }

    // --- Chat AJAX ---

    public function chat_fetch() {
        $client_id = $this->session->userdata('user_id');
        $admin_id = 1;
        $this->Message_model->mark_as_read($client_id, $admin_id);
        $msgs = $this->Message_model->get_conversation($client_id, $admin_id);
        $html = '';
        foreach ($msgs as $m) {
            $isMe = $m->sender_id == $client_id;
            $html .= "<div class=\"flex " . ($isMe ? 'justify-end' : 'justify-start') . " mb-3\">
                <div class=\"max-w-[75%] rounded-xl px-4 py-2.5 text-sm " . ($isMe ? 'text-white' : 'text-gray-200') . "\" style=\"background:" . ($isMe ? '#22c55e' : '#2d2c33') . ";\">
                    <p>" . htmlspecialchars($m->message) . "</p>
                    <p class=\"text-[10px] mt-1 " . ($isMe ? 'text-white/70' : 'text-gray-500') . "\">" . date('h:i A', strtotime($m->created_at)) . "</p>
                </div>
            </div>";
        }
        echo $html;
    }

    public function chat_send() {
        $client_id = $this->session->userdata('user_id');
        $admin_id = 1;
        $message = $this->input->post('message');
        if ($message) {
            $this->Message_model->send($client_id, $admin_id, $message);
            $bot_reply = $this->Message_model->chatbot_reply($message);
            $this->Message_model->send(1, $client_id, $bot_reply);
            echo 'ok';
        } else {
            echo 'error';
        }
    }
}
