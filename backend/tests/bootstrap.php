<?php

// Ensure APP_ENV is set for Symfony's DotEnv
$_SERVER['APP_ENV'] = 'test';
$_ENV['APP_ENV'] = 'test';

require dirname(__DIR__).'/vendor/autoload.php';