<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Message_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    public function send($sender_id, $receiver_id, $message) {
        $data = array(
            'sender_id'   => $sender_id,
            'receiver_id' => $receiver_id,
            'message'     => $message,
            'is_read'     => 0
        );
        $this->db->insert('messages', $data);
        return $this->db->insert_id();
    }

    public function get_conversation($user1_id, $user2_id, $limit = 50) {
        return $this->db->select('m.*, u.name as sender_name')
            ->from('messages m')
            ->join('users u', 'u.id = m.sender_id')
            ->group_start()
                ->where('m.sender_id', $user1_id)->where('m.receiver_id', $user2_id)
            ->group_end()
            ->or_group_start()
                ->where('m.sender_id', $user2_id)->where('m.receiver_id', $user1_id)
            ->group_end()
            ->order_by('m.created_at', 'ASC')
            ->limit($limit)
            ->get()->result();
    }

    public function get_unread_count($user_id) {
        return $this->db->where('receiver_id', $user_id)
            ->where('is_read', 0)
            ->count_all_results('messages');
    }

    public function get_unread_by_sender($user_id) {
        return $this->db->select('sender_id, COUNT(*) as cnt')
            ->from('messages')
            ->where('receiver_id', $user_id)
            ->where('is_read', 0)
            ->group_by('sender_id')
            ->get()->result();
    }

    public function mark_as_read($receiver_id, $sender_id) {
        return $this->db->where('receiver_id', $receiver_id)
            ->where('sender_id', $sender_id)
            ->where('is_read', 0)
            ->update('messages', array('is_read' => 1));
    }

    public function get_conversations($user_id) {
        $sql = "SELECT u.id, u.name, u.email, m.message as last_message,
                       m.created_at as last_time, m.sender_id as last_sender
                FROM users u
                JOIN (
                    SELECT IF(sender_id = ?, receiver_id, sender_id) as other_id,
                           MAX(created_at) as last_time
                    FROM messages
                    WHERE sender_id = ? OR receiver_id = ?
                    GROUP BY other_id
                ) sub ON sub.other_id = u.id
                JOIN messages m ON m.created_at = sub.last_time
                    AND ((m.sender_id = ? AND m.receiver_id = u.id)
                      OR (m.sender_id = u.id AND m.receiver_id = ?))
                ORDER BY m.created_at DESC";
        return $this->db->query($sql, array($user_id, $user_id, $user_id, $user_id, $user_id))->result();
    }

    public function chatbot_reply($message) {
        $msg = strtolower(trim($message));

        $rules = array(
            '/\b(hello|hi|hey|good morning|good evening|good day)\b/' =>
                "Hello! Welcome to The Photo Cabin. How can I assist you today?",

            '/\b(price|pricing|cost|how much|rate|rates|package|packages)\b/' =>
                "Our packages:\n• Basic – \$150 (2 hrs, 50 photos)\n• Standard – \$350 (4 hrs, 150 photos)\n• Premium – \$600 (6 hrs, 300 photos + album)\n\nReady to book? Just click an available date on the calendar!",

            '/\b(book|booking|schedule|reserve|appointment)\b/' =>
                "Booking is easy! Just log in to your client dashboard, pick an available date on the calendar, fill in the details, and submit. An admin will approve your booking shortly.",

            '/\b(cancel|cancellation|refund)\b/' =>
                "To cancel a booking, please message an admin directly through this chat. Cancellation requests are handled on a case-by-case basis.",

            '/\b(hours|time|operation|open|available)\b/' =>
                "Our operating hours are Monday to Saturday, 8:00 AM to 6:00 PM. You can book any available time slot within those hours.",

            '/\b(contact|phone|email|reach|support)\b/' =>
                "You can reach us at support@thephotocabin.com or call us at (02) 1234-5678. Our team is happy to help!",

            '/\b(payment|pay|gcash|bank transfer|credit card)\b/' =>
                "We accept GCash, Bank Transfer, and Credit Card. Full payment or 50% half-payment options are available once your booking is approved.",

            '/\b(admin|agent|human|person|real|representative)\b/' =>
                "Let me connect you with an admin. They'll be able to assist you shortly!",

            '/\b(thank|thanks|appreciate)\b/' =>
                "You're welcome! Feel free to ask if you have more questions. 😊",

            '/\b(photo|photographer|coverage|event|wedding|debut|corporate)\b/' =>
                "We cover all types of events — weddings, debuts, corporate events, portraits, and more. Check out our home page for sample work!",
        );

        foreach ($rules as $pattern => $reply) {
            if (preg_match($pattern, $msg)) {
                return $reply;
            }
        }

        return "I'm not sure about that. Let me connect you with an admin who can help!";
    }
}
