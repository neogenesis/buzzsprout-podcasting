<?php
if ( !defined('WP_UNINSTALL_PLUGIN') ) {
    exit();
}
	
delete_option('buzzsprout-podcasting');
delete_option('buzzsprout-podcasting-logs');

// Clear scheduled cron
wp_clear_scheduled_hook('buzzsprout_podcasting_sync_feeds');