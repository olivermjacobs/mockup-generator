<?php

if (! defined('ABSPATH')) {
	exit;
}

class AIBMG_Database {
	/**
	 * Get table name with WP prefix.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'ai_badge_designs';
	}

	/**
	 * Create database table on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		global $wpdb;

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			logo_url TEXT NOT NULL,
			size VARCHAR(50) NOT NULL,
			metal VARCHAR(50) NOT NULL,
			clasp VARCHAR(50) NOT NULL,
			front_image_url TEXT NOT NULL,
			back_image_url TEXT NOT NULL,
			status VARCHAR(20) NOT NULL,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
			ip_hash VARCHAR(64) NOT NULL,
			PRIMARY KEY (id)
		) {$charset_collate};";

		dbDelta($sql);
	}
}
