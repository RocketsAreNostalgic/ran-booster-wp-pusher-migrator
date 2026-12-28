<?php
/**
 * Plugin Name: RAN Booster Migrator for WP Pusher
 * Plugin URI: https://github.com/RocketsAreNostalgic/ran-booster-wp-pusher-migrator
 * Description: Migrates supported retained WP Pusher package ownership into RAN Booster.
 * x-release-please-start-version
 * Version: 0.1.0-beta.14
 * x-release-please-end
 * Requires at least: 7.0
 * Requires PHP: 8.3
 * Requires Plugins: ran-booster
 * Tested up to: 7.0
 * Author: Rockets Are Nostalgic
 * Author URI: https://github.com/RocketsAreNostalgic
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ran-booster-wp-pusher-migrator
 * Update URI: https://github.com/RocketsAreNostalgic/ran-booster-wp-pusher-migrator
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/src/Autoloader.php';

\RAN\BoosterWpPusherMigrator\Autoloader::register();
( new \RAN\BoosterWpPusherMigrator\Plugin() )->register();
