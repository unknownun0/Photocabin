<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$autoload['packages'] = array();
$autoload['libraries'] = array('form_validation', 'session', 'database');
$autoload['drivers'] = array();
$autoload['helper'] = array('url', 'form', 'html');
$autoload['config'] = array();
$autoload['language'] = array();
$autoload['model'] = array('User_model', 'Booking_model', 'Message_model', 'Payment_log_model');
