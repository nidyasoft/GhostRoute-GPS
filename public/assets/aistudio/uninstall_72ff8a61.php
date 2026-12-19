<?php
/**
 * Uninstall handler for Epic Managing System License Manager.
 *
 * CRITICAL ZERO-DATA-LOSS GUARANTEE:
 * Deleting or reinstalling this plugin MUST NEVER drop wp_emslm_* tables,
 * delete Ed25519 signing keys, remove commercial licenses, or erase backups.
 * Commercial license records and cryptographic keys are preserved permanently
 * inside WordPress database and wp-content/uploads/emslm-backups/.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Clear only transient caches & cron hooks; NEVER delete database tables or core options/keys.
wp_clear_scheduled_hook( 'emslm_scheduled_backup_event' );
delete_transient( 'emslm_aios_self_test_cache' );
