<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends CI_Controller {

    function __construct() {
        parent::__construct();
    }

    public function index() {
        $data['title'] = 'The Photo Cabin — Book Your Moment';
        $data['images'] = $this->_get_gallery_images();
        $data['album_images'] = $this->_get_album_images();
        $data['video_url'] = $this->_get_video_file();
        $data['css'] = 'home';
        $this->load->view('partials/header', $data);
        $this->load->view('home_view', $data);
        $this->load->view('partials/footer');
    }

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

    private function _get_album_images() {
        $config_file = FCPATH . 'assets/images/Gallery/album_config.json';
        $selected = [];
        if (file_exists($config_file)) {
            $filenames = json_decode(file_get_contents($config_file), true);
            if (is_array($filenames)) {
                foreach ($filenames as $f) {
                    $path = FCPATH . 'assets/images/Gallery/' . $f;
                    if (file_exists($path)) {
                        $selected[] = 'assets/images/Gallery/' . $f;
                    }
                }
            }
        }
        // Fall back to all gallery images if album config is empty
        if (empty($selected)) {
            $all = $this->_get_gallery_images();
            $selected = array_slice($all, 0, 6);
        }
        return $selected;
    }

    public function gallery() {
        $data['title'] = 'Gallery — The Photo Cabin';
        $data['images'] = $this->_get_gallery_images();
        $data['css'] = 'home';
        $this->load->view('partials/header', $data);
        $this->load->view('gallery_view', $data);
        $this->load->view('partials/footer');
    }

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
}
