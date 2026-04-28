<?php
/**
 * Plugin Name: MailCoins
 * Plugin URI:  https://mailcoins.com/
 * Description: Mail-in coin appraisal flow, store locations, and a numismatic learning center for AGC Store / MailCoins.
 * Version:     0.2.0
 * Author:      AGC Store
 * Author URI:  https://agcstore.com/
 * License:     GPL-2.0-or-later
 * Text Domain: mailcoins
 * Domain Path: /languages
 *
 * @package MailCoins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MAILCOINS_VERSION', '0.2.0' );
define( 'MAILCOINS_FILE', __FILE__ );
define( 'MAILCOINS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MAILCOINS_URL', plugin_dir_url( __FILE__ ) );

require_once MAILCOINS_DIR . 'includes/class-mailcoins-plugin.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-mail-in.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-locations.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-learning-center.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-seo.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-nav.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-assets.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-settings.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-faq.php';
require_once MAILCOINS_DIR . 'includes/class-mailcoins-submissions.php';

register_activation_hook( __FILE__, array( 'MailCoins_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MailCoins_Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'MailCoins_Plugin', 'instance' ) );
