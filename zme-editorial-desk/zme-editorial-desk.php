<?php
/**
 * Plugin Name: ZME Editorial Desk
 * Description: WordPress-native editorial assignments, internal comments, activity tracking, and notifications for ZME Science.
 * Version: 1.0.0
 * Author: ZME Science
 * License: GPL-2.0-or-later
 * Text Domain: zme-editorial-desk
 *
 * @package ZME_Editorial_Desk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZME_ED_VERSION', '1.0.0' );
define( 'ZME_ED_FILE', __FILE__ );
define( 'ZME_ED_PATH', plugin_dir_path( __FILE__ ) );
define( 'ZME_ED_URL', plugin_dir_url( __FILE__ ) );

require_once ZME_ED_PATH . 'includes/class-zme-editorial-desk.php';

register_activation_hook( __FILE__, array( 'ZME_Editorial_Desk', 'activate' ) );

ZME_Editorial_Desk::instance();
