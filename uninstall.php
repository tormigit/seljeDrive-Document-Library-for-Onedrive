<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('sodl_client_id');
delete_option('sodl_client_secret');
delete_option('sodl_token');
delete_option('sodl_libraries');
delete_option('sodl_salt_hash');

delete_transient('sodl_oauth_state');
