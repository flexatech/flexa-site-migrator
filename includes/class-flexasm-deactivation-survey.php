<?php
namespace Flexa\SiteMigrator;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Wires the reusable Deactivation Intelligence client SDK into Flexa Site Migrator.
 *
 * The SDK is a thin, best-effort feedback client that runs only on the Plugins
 * screen. When the user deactivates the plugin it shows a short optional survey
 * asking why, sends the result to the central platform, then lets the
 * deactivation proceed. It never blocks or delays deactivation.
 *
 * The bundled SDK lives outside the plugin namespace, so it is required
 * explicitly rather than through the class-file includes above.
 */
final class Deactivation_Survey {

	/** Central platform base URL (no trailing slash). */
	const API_URL = 'https://product-intelligence.flexacommerce.com';


	/**
	 * Where the modal's "Get help" link points. One address for every Flexa
	 * plugin, so the link means the same thing wherever a user meets it.
	 */
	const SUPPORT_URL = 'https://flexacommerce.com/support';
	/**
	 * Put this plugin's copy of the SDK on the ballot.
	 *
	 * Called from the bootstrap at plugin-file load time. The SDK client is a
	 * single global class, so on a site running several Flexa plugins only one
	 * bundled copy can define it, and that copy also serves the JS and CSS for
	 * every product (its enqueue resolves them relative to its own file).
	 * `loader.php` turns the include into an offer: every copy registers its
	 * version, and the newest one is loaded at `plugins_loaded`. Registering
	 * after that point means this copy missed the vote and the site keeps
	 * running whatever older copy a neighbouring plugin shipped.
	 *
	 * Deliberately not gated on the `enabled` filter: a filter cannot be trusted
	 * to exist this early, and offering the file costs nothing. Whether the
	 * survey runs for THIS plugin is decided below; a copy that wins the vote
	 * while disabled here still serves the other products correctly.
	 */
	public static function preload() {
		$loader = FLEXASM_PATH . 'libraries/deactivation-intelligence/src/loader.php';
		if ( is_readable( $loader ) ) {
			require_once $loader;
		}
	}

	public static function boot() {
		// Let a site turn the survey off entirely (e.g. privacy-conscious hosts).
		if ( ! apply_filters( 'flexa_site_migrator/deactivation_survey/enabled', true ) ) {
			return;
		}

		if ( ! function_exists( 'deactivation_intelligence_init' ) ) {
			return;
		}

		\deactivation_intelligence_init(
			apply_filters(
				'flexa_site_migrator/deactivation_survey/config',
				array(
					'product'     => 'flexa-site-migrator',
					'tier'        => 'free',
					'version'     => FLEXASM_VERSION,
					'plugin_file' => plugin_basename( FLEXASM_PATH . 'flexa-site-migrator.php' ),
					'api_url'     => self::API_URL,
					'support_url' => self::SUPPORT_URL,
				)
			)
		);
	}
}
