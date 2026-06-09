<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'home';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

$route['login']    = 'auth/login';
$route['register'] = 'auth/register';
$route['verify']   = 'auth/verify';
$route['logout']   = 'auth/logout';
