<?php
// Local test helper: ?rosangela_dev=ignore-users&set=none|default
header( 'Content-Type: text/plain' );
update_option( 'wcf_ca_ignore_users', 'none' === ( $_GET['set'] ?? '' ) ? array() : array( 'administrator', 'shop_manager' ) );
echo wp_json_encode( get_option( 'wcf_ca_ignore_users' ) );
