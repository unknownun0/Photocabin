<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin extends CI_Controller {

    function __construct() {
        parent::__construct();
        if (!$this->session->userdata('logged_in') || $this->session->userdata('role') !== 'admin') {
            redirect('login');
        }
    }

    private function _get_admin_email() {
        $admin = $this->db->where('role', 'admin')->get('users')->row();
        return $admin ? $admin->email : 'admin@gmail.com';
    }

    public function dashboard() {
        $tab = $this->input->get('tab') ?: 'calendar';
        $data['title'] = 'Admin Dashboard — The Photo Cabin';
        $data['css'] = 'admin';
        $data['tab'] = $tab;
        $data['bookings'] = $this->Booking_model->get_all_bookings();
        $data['events'] = $this->Booking_model->get_calendar_events();
        $data['clients'] = $this->User_model->get_all_clients();
        $data['paylogs'] = $this->Payment_log_model->get_all();

        $month = $this->input->get('month') ?: date('m');
        $year  = $this->input->get('year') ?: date('Y');
        $data['cal_month'] = str_pad($month, 2, '0', STR_PAD_LEFT);
        $data['cal_year']  = $year;

        // History filter
        $filter_mode = $this->input->get('filter_mode') ?: 'week';
        $data['filter_mode'] = $filter_mode;
        $data['filter_day'] = $this->input->get('filter_day') ?: date('Y-m-d');
        $data['filter_week'] = $this->input->get('filter_week') ?: date('Y-m-d');
        $data['filter_month'] = $this->input->get('filter_month') ?: date('m');
        $data['filter_year'] = $this->input->get('filter_year') ?: date('Y');

        $all = $this->Booking_model->get_all_bookings();

        switch ($filter_mode) {
            case 'day':
                $d = $data['filter_day'];
                $filtered = array_filter($all, function($b) use ($d) {
                    return $b->created_at === $d;
                });
                $data['date_label'] = date('F j, Y', strtotime($d));
                break;

            case 'week':
                $start = new DateTime($data['filter_week']);
                $start->modify('monday this week');
                $end = clone $start;
                $end->modify('sunday this week');
                $s = $start->format('Y-m-d');
                $e = $end->format('Y-m-d');
                $filtered = array_filter($all, function($b) use ($s, $e) {
                    return $b->created_at >= $s && $b->created_at <= $e;
                });
                $data['date_label'] = $start->format('M j') . ' — ' . $end->format('M j, Y');
                $data['week_start'] = $s;
                $data['week_end'] = $e;
                break;

            case 'month':
                $m = $data['filter_month'];
                $y = $data['filter_year'];
                $filtered = array_filter($all, function($b) use ($m, $y) {
                    return date('m', strtotime($b->created_at)) === str_pad($m, 2, '0', STR_PAD_LEFT)
                        && date('Y', strtotime($b->created_at)) === $y;
                });
                $data['date_label'] = date('F Y', strtotime($y . '-' . $m . '-01'));
                break;

            case 'year':
                $y = $data['filter_year'];
                $filtered = array_filter($all, function($b) use ($y) {
                    return date('Y', strtotime($b->created_at)) === $y;
                });
                $data['date_label'] = $y;
                break;

            default:
                $filtered = $all;
                $data['date_label'] = 'All';
        }

        $data['filtered'] = $filtered;
        $data['pending_count'] = $this->Booking_model->count_by_status('pending');
        $data['approved_count'] = $this->Booking_model->count_by_status('approved');

        // Gallery images
        $data['gallery_images'] = $this->_get_gallery_images();
        $data['album_filenames'] = $this->_get_album_filenames();
        $data['video_file'] = $this->_get_video_file();

        $this->load->view('partials/header', $data);
        $this->load->view('admin_dashboard', $data);
        $this->load->view('partials/footer');
    }

    public function approve($id) {
        $this->Booking_model->approve($id);
        $booking = $this->Booking_model->get($id);
        $this->_notify_client($booking, 'approved');
        $this->session->set_flashdata('success', 'Booking approved successfully.');
        redirect('admin/dashboard?tab=history');
    }

    public function disapprove($id) {
        $this->Booking_model->disapprove($id);
        $booking = $this->Booking_model->get($id);
        $this->_notify_client($booking, 'disapproved');
        $this->session->set_flashdata('success', 'Booking disapproved.');
        redirect('admin/dashboard?tab=history');
    }

    public function confirm_payment($id) {
        $booking = $this->Booking_model->get($id);
        if (!$booking) {
            $this->session->set_flashdata('success', 'Booking not found.');
            redirect('admin/dashboard?tab=history');
        }

        $this->Booking_model->update_payment($id, array('payment_status' => 'paid'));
        $this->db->where('booking_id', $id)->update('payment_logs', array('status' => 'completed'));

        // Send receipt
        $log = $this->db->where('booking_id', $id)->order_by('created_at', 'DESC')->get('payment_logs')->row();
        $amount = $log ? $log->amount : 0;
        $type = $log ? $log->payment_type : 'full';
        $email = $log ? $log->receipt_email : $booking->client_email;

        $this->_send_receipt($email, $booking, $amount, $type);

        $this->session->set_flashdata('success', 'Payment confirmed. Receipt sent to ' . $email);
        redirect('admin/dashboard?tab=history');
    }

    private function _notify_client($booking, $status) {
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
            $mail->addAddress($booking->client_email);

            $isApproved = $status === 'approved';
            $statusColor = $isApproved ? '#22c55e' : '#ef4444';
            $statusIcon  = $isApproved ? '&#10004;' : '&#10008;';
            $statusLabel = $isApproved ? 'Approved' : 'Disapproved';
            $message     = $isApproved
                ? 'Your booking has been approved! We look forward to serving you.'
                : 'Unfortunately, your booking request has been disapproved. Please contact us for more details.';

            $mail->isHTML(true);
            $mail->Subject = 'Booking #' . $booking->id . ' — ' . $statusLabel;
            $body = '
            <div style="background:#1e1d22;color:#fff;font-family:sans-serif;padding:30px;max-width:600px;margin:0 auto;border-radius:12px;border:1px solid #2d2c33;">
                <div style="text-align:center;margin-bottom:25px;">
                    <div style="font-size:40px;color:#e0b775;">📷</div>
                    <h1 style="color:#e0b775;margin:5px 0;">The Photo Cabin</h1>
                    <p style="color:' . $statusColor . ';font-weight:bold;font-size:18px;">' . $statusIcon . ' Booking ' . $statusLabel . '</p>
                </div>
                <p style="color:#fff;font-size:15px;text-align:center;margin-bottom:20px;">' . $message . '</p>
                <table style="width:100%;border-collapse:collapse;font-size:14px;">
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Booking ID</td><td style="padding:8px 0;text-align:right;color:#fff;">#' . $booking->id . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Event</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->event . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Date</td><td style="padding:8px 0;text-align:right;color:#fff;">' . date('M d, Y', strtotime($booking->booking_date)) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Time</td><td style="padding:8px 0;text-align:right;color:#fff;">' . date('h:i A', strtotime($booking->start_time ?? $booking->booking_time)) . ' — ' . date('h:i A', strtotime($booking->end_time)) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Package</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->package . '</td></tr>
                </table>
                <hr style="border-color:#2d2c33;margin:20px 0;">
                <p style="color:#9CA3AF;font-size:12px;text-align:center;">Thank you for choosing The Photo Cabin!<br>If you have any questions, chat with us on your client dashboard.</p>
            </div>';
            $mail->Body = $body;
            $mail->AltBody = 'Booking #' . $booking->id . ' has been ' . $statusLabel . '. ' . $message;

            $mail->send();
        } catch (Exception $e) {
            log_message('error', 'PHPMailer notify client: ' . $mail->ErrorInfo);
        }
    }

    public function reschedule($id) {
        $date = $this->input->post('booking_date');
        $start = $this->input->post('start_time');
        $end   = $this->input->post('end_time');
        if ($date && $start && $end) {
            $this->Booking_model->reschedule($id, $date, $start, $end);
            $booking = $this->Booking_model->get($id);
            $this->_notify_reschedule($booking, $date, $start, $end);
            $this->session->set_flashdata('success', 'Booking rescheduled successfully.');
        }
        redirect('admin/dashboard?tab=history');
    }

    public function toggle_user($id) {
        $this->User_model->toggle_status($id);
        $this->session->set_flashdata('success', 'User status updated.');
        redirect('admin/dashboard?tab=management');
    }

    private function _notify_reschedule($booking, $new_date, $new_time, $new_end = null) {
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
            $mail->addAddress($booking->client_email);

            $mail->isHTML(true);
            $mail->Subject = 'Booking #' . $booking->id . ' — Rescheduled';
            $timeRange = date('h:i A', strtotime($new_time)) . ($new_end ? ' — ' . date('h:i A', strtotime($new_end)) : '');
            $body = '
            <div style="background:#1e1d22;color:#fff;font-family:sans-serif;padding:30px;max-width:600px;margin:0 auto;border-radius:12px;border:1px solid #2d2c33;">
                <div style="text-align:center;margin-bottom:25px;">
                    <div style="font-size:40px;color:#e0b775;">📷</div>
                    <h1 style="color:#e0b775;margin:5px 0;">Booking Rescheduled</h1>
                </div>
                <p style="color:#84cc16;font-weight:bold;font-size:16px;text-align:center;">&#128197; Your booking has been rescheduled</p>
                <table style="width:100%;border-collapse:collapse;font-size:14px;">
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Booking ID</td><td style="padding:8px 0;text-align:right;color:#fff;">#' . $booking->id . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Event</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->event . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">New Date</td><td style="padding:8px 0;text-align:right;color:#fff;font-weight:bold;">' . date('M d, Y', strtotime($new_date)) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">New Time</td><td style="padding:8px 0;text-align:right;color:#fff;font-weight:bold;">' . $timeRange . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Package</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->package . '</td></tr>
                </table>
                <hr style="border-color:#2d2c33;margin:20px 0;">
                <p style="color:#9CA3AF;font-size:12px;text-align:center;">Please check your client dashboard for the updated schedule.<br>Contact us if you have any concerns.</p>
            </div>';
            $mail->Body = $body;
            $mail->AltBody = 'Booking #' . $booking->id . ' has been rescheduled to ' . $new_date . ' at ' . $timeRange . '.';

            $mail->send();
        } catch (Exception $e) {
            log_message('error', 'PHPMailer reschedule: ' . $mail->ErrorInfo);
        }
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
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Client</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->client_name . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Event</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->event . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Date</td><td style="padding:8px 0;text-align:right;color:#fff;">' . date('M d, Y', strtotime($booking->booking_date)) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Time</td><td style="padding:8px 0;text-align:right;color:#fff;">' . date('h:i A', strtotime($booking->start_time ?? $booking->booking_time)) . ' — ' . date('h:i A', strtotime($booking->end_time)) . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Package</td><td style="padding:8px 0;text-align:right;color:#fff;">' . $booking->package . '</td></tr>
                    <tr><td style="padding:8px 0;color:#9CA3AF;">Payment Method</td><td style="padding:8px 0;text-align:right;color:#fff;">' . ucfirst($booking->payment_method) . '</td></tr>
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
            log_message('error', 'PHPMailer receipt: ' . $mail->ErrorInfo);
        }
    }

    // --- Chat AJAX ---

    public function chat_list() {
        $admin_id = $this->session->userdata('user_id');
        $convs = $this->Message_model->get_conversations($admin_id);
        $unread = $this->Message_model->get_unread_by_sender($admin_id);
        $unreadMap = [];
        foreach ($unread as $u) $unreadMap[$u->sender_id] = $u->cnt;
        $html = '';
        foreach ($convs as $c) {
            $count = isset($unreadMap[$c->id]) ? $unreadMap[$c->id] : 0;
            $badge = $count > 0 ? "<span class=\"ml-auto bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full\">$count</span>" : '';
            $preview = strlen($c->last_message) > 40 ? substr($c->last_message, 0, 40) . '...' : $c->last_message;
            $html .= "<div class=\"flex items-center gap-3 p-3 rounded-xl cursor-pointer hover:bg-[#2d2c33] transition chat-user\" data-user=\"{$c->id}\">
                <div class=\"w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold\" style=\"background:#e0b77533;color:#e0b775;\">" . substr($c->name, 0, 1) . "</div>
                <div class=\"flex-1 min-w-0\">
                    <p class=\"text-white text-sm font-medium truncate\">{$c->name}</p>
                    <p class=\"text-gray-500 text-xs truncate\">$preview</p>
                </div>
                $badge
            </div>";
        }
        if (!$html) $html = '<p class="text-gray-500 text-sm text-center py-4">No conversations yet.</p>';
        echo $html;
    }

    public function chat_fetch($user_id) {
        $admin_id = $this->session->userdata('user_id');
        $this->Message_model->mark_as_read($admin_id, $user_id);
        $msgs = $this->Message_model->get_conversation($admin_id, $user_id);
        $html = '';
        foreach ($msgs as $m) {
            $isMe = $m->sender_id == $admin_id;
            $html .= "<div class=\"flex " . ($isMe ? 'justify-end' : 'justify-start') . " mb-3\">
                <div class=\"max-w-[75%] rounded-xl px-4 py-2.5 text-sm " . ($isMe ? 'text-white' : 'text-gray-200') . "\" style=\"background:" . ($isMe ? '#e0b775' : '#2d2c33') . ";\">
                    <p>" . htmlspecialchars($m->message) . "</p>
                    <p class=\"text-[10px] mt-1 " . ($isMe ? 'text-white/70' : 'text-gray-500') . "\">" . date('h:i A', strtotime($m->created_at)) . "</p>
                </div>
            </div>";
        }
        echo $html;
    }

    public function chat_send() {
        $admin_id = $this->session->userdata('user_id');
        $receiver_id = $this->input->post('receiver_id');
        $message = $this->input->post('message');
        if ($receiver_id && $message) {
            $this->Message_model->send($admin_id, $receiver_id, $message);
            echo 'ok';
        } else {
            echo 'error';
        }
    }

    // ========== Gallery Management ==========

    private function _get_gallery_images() {
        $path = FCPATH . 'assets/images/Gallery/';
        $images = [];
        if (is_dir($path)) {
            $files = scandir($path);
            foreach ($files as $f) {
                if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $f)) {
                    $images[] = 'assets/images/Gallery/' . $f;
                }
            }
        }
        return $images;
    }

    private function _get_album_filenames() {
        $config_file = FCPATH . 'assets/images/Gallery/album_config.json';
        if (file_exists($config_file)) {
            $data = json_decode(file_get_contents($config_file), true);
            return is_array($data) ? $data : [];
        }
        return [];
    }

    private function _save_album_filenames($filenames) {
        $config_file = FCPATH . 'assets/images/Gallery/album_config.json';
        file_put_contents($config_file, json_encode(array_values($filenames)));
    }

    public function gallery_upload() {
        $config['upload_path']   = FCPATH . 'assets/images/Gallery/';
        $config['allowed_types'] = 'jpg|jpeg|png|gif|webp';
        $config['max_size']      = 5120;
        $config['encrypt_name']  = true;
        $this->load->library('upload', $config);

        $files = $_FILES['gallery_images'];
        $names = $files['name'];
        $uploaded = 0;
        $errors = [];

        for ($i = 0; $i < count($names); $i++) {
            $_FILES['gallery_image']['name']     = $files['name'][$i];
            $_FILES['gallery_image']['type']     = $files['type'][$i];
            $_FILES['gallery_image']['tmp_name']  = $files['tmp_name'][$i];
            $_FILES['gallery_image']['error']     = $files['error'][$i];
            $_FILES['gallery_image']['size']      = $files['size'][$i];

            if ($this->upload->do_upload('gallery_image')) {
                $uploaded++;
            } else {
                $errors[] = $this->upload->display_errors('', '');
            }
        }

        if ($uploaded > 0) {
            $this->session->set_flashdata('gallery_msg', "$uploaded image(s) uploaded successfully.");
        } else {
            $this->session->set_flashdata('gallery_msg', implode(', ', $errors));
            $this->session->set_flashdata('gallery_error', true);
        }
        redirect('admin/dashboard?tab=gallery');
    }

    public function gallery_delete($filename) {
        $filepath = FCPATH . 'assets/images/Gallery/' . basename($filename);
        if (file_exists($filepath)) {
            unlink($filepath);
            $this->session->set_flashdata('gallery_msg', 'Image deleted.');
            // Remove from album config if present
            $album = $this->_get_album_filenames();
            $idx = array_search(basename($filename), $album);
            if ($idx !== false) {
                array_splice($album, $idx, 1);
                $this->_save_album_filenames($album);
            }
        } else {
            $this->session->set_flashdata('gallery_msg', 'File not found.');
            $this->session->set_flashdata('gallery_error', true);
        }
        redirect('admin/dashboard?tab=gallery');
    }

    public function gallery_toggle_album($filename) {
        $filename = basename($filename);
        $filepath = FCPATH . 'assets/images/Gallery/' . $filename;
        if (!file_exists($filepath)) {
            $this->session->set_flashdata('gallery_msg', 'File not found.');
            $this->session->set_flashdata('gallery_error', true);
            redirect('admin/dashboard?tab=gallery');
        }

        $album = $this->_get_album_filenames();
        $idx = array_search($filename, $album);
        if ($idx !== false) {
            array_splice($album, $idx, 1);
            $this->session->set_flashdata('gallery_msg', "\"$filename\" removed from album.");
        } else {
            $album[] = $filename;
            $this->session->set_flashdata('gallery_msg', "\"$filename\" added to album.");
        }
        $this->_save_album_filenames($album);
        redirect('admin/dashboard?tab=gallery');
    }

    // ========== Video Management ==========

    private function _get_video_file() {
        $path = FCPATH . 'assets/videos/';
        if (is_dir($path)) {
            $files = scandir($path);
            foreach ($files as $f) {
                if (preg_match('/\.mp4$/i', $f)) {
                    return 'assets/videos/' . $f;
                }
            }
        }
        return null;
    }

    public function gallery_video_upload() {
        // Delete old video
        $old = $this->_get_video_file();
        if ($old) {
            $old_path = FCPATH . $old;
            if (file_exists($old_path)) unlink($old_path);
        }

        $config['upload_path']   = FCPATH . 'assets/videos/';
        $config['allowed_types'] = 'mp4';
        $config['max_size']      = 102400; // 100MB
        $config['overwrite']     = true;
        $config['file_name']     = 'sample.mp4';
        $this->load->library('upload', $config);

        if ($this->upload->do_upload('video_file')) {
            $this->session->set_flashdata('gallery_msg', 'Video uploaded successfully.');
        } else {
            $this->session->set_flashdata('gallery_msg', $this->upload->display_errors('', ''));
            $this->session->set_flashdata('gallery_error', true);
        }
        redirect('admin/dashboard?tab=gallery');
    }

    public function gallery_video_delete() {
        $file = $this->_get_video_file();
        if ($file) {
            $path = FCPATH . $file;
            if (file_exists($path)) unlink($path);
            $this->session->set_flashdata('gallery_msg', 'Video deleted.');
        } else {
            $this->session->set_flashdata('gallery_msg', 'No video to delete.');
            $this->session->set_flashdata('gallery_error', true);
        }
        redirect('admin/dashboard?tab=gallery');
    }
}
