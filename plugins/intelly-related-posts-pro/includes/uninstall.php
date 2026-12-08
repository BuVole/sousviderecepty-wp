<?php
register_deactivation_hook(IRPP_PLUGIN_FILE, 'irpp_uninstall');
function irpp_uninstall($networkwide=NULL) {
	global $wpdb, $irpp;
    $irpp->Options->setActive(FALSE);
}
