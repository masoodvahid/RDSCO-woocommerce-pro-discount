<?php
/**
 * Updates from GitHub releases.
 *
 * WordPress only looks for plugin updates every 12 hours and keeps the
 * answer in a site transient. To make new releases show up quickly, this
 * class keeps its own small cache (refreshed at the interval chosen in the
 * settings) and adds its answer every time WordPress reads the update
 * transient. "Check now" skips every cache and asks GitHub directly.
 *
 * @package RDSCO_Pro_Discount
 */

defined( 'ABSPATH' ) || exit;

/**
 * GitHub release updater.
 */
class RDSCO_PD_Updater {

	const CACHE_OPTION = 'rdsco_pd_update_cache';
	const ASSET_NAME   = 'rdsco-woocommerce-pro-discount.zip';

	/**
	 * Single instance.
	 *
	 * @var RDSCO_PD_Updater|null
	 */
	private static $instance = null;

	/**
	 * Release fetched during this request.
	 *
	 * @var array|null
	 */
	private $fetched = null;

	/**
	 * Returns the single instance.
	 *
	 * @return RDSCO_PD_Updater
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks.
	 */
	private function __construct() {
		add_filter( 'site_transient_update_plugins', array( $this, 'inject_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_folder_name' ), 10, 4 );
		add_filter( 'http_request_args', array( $this, 'auth_header' ), 10, 2 );
		add_filter( 'auto_update_plugin', array( $this, 'auto_update' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( $this, 'after_upgrade' ), 10, 2 );
		add_filter( 'plugin_action_links_' . RDSCO_PD_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_post_rdsco_pd_check_update', array( $this, 'handle_check_now' ) );
	}

	/**
	 * Folder name of the installed plugin, used as the update slug.
	 *
	 * @return string
	 */
	public static function slug() {
		return dirname( RDSCO_PD_BASENAME );
	}

	/**
	 * Cached data: checked (time), release (array|null), error (string).
	 *
	 * @return array
	 */
	private function cache() {
		$cache = get_option( self::CACHE_OPTION, array() );
		return wp_parse_args(
			is_array( $cache ) ? $cache : array(),
			array(
				'checked' => 0,
				'release' => null,
				'error'   => '',
			)
		);
	}

	/**
	 * Latest release, from the cache when it is fresh enough.
	 *
	 * @param bool $force Ask GitHub now, skipping every cache.
	 * @return array|null Keys: version, tag, package, url, published, body.
	 */
	public function get_release( $force = false ) {
		if ( ! $force && null !== $this->fetched ) {
			return $this->fetched;
		}
		$cache    = $this->cache();
		$interval = max( 1, (int) RDSCO_PD_Settings::get( 'update_interval' ) ) * HOUR_IN_SECONDS;
		$fresh    = ( time() - (int) $cache['checked'] ) < $interval;
		$may_ask  = is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI );

		if ( ! $force && ( $fresh || ! $may_ask ) ) {
			return $cache['release'];
		}

		$result = $this->fetch_release();
		if ( is_wp_error( $result ) ) {
			$cache['error'] = $result->get_error_message();
		} else {
			$cache['release'] = $result;
			$cache['error']   = '';
		}
		$cache['checked'] = time();
		update_option( self::CACHE_OPTION, $cache, false );
		$this->fetched = $cache['release'];
		return $cache['release'];
	}

	/**
	 * GitHub API request headers, with no caching.
	 *
	 * @return array
	 */
	private function headers() {
		$headers = array(
			'Accept'        => 'application/vnd.github+json',
			'Cache-Control' => 'no-cache, no-store, max-age=0',
			'Pragma'        => 'no-cache',
		);
		$token = (string) RDSCO_PD_Settings::get( 'github_token' );
		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}
		return $headers;
	}

	/**
	 * Calls the GitHub API.
	 *
	 * @param string $path Path after /repos/{owner}/{repo}.
	 * @return array|WP_Error Decoded JSON.
	 */
	private function api( $path ) {
		$url      = 'https://api.github.com/repos/' . RDSCO_PD_GITHUB_REPO . $path;
		$url      = add_query_arg( 'nocache', time(), $url );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 10,
				'headers'    => $this->headers(),
				'user-agent' => 'RDSCO-Pro-Discount-Updater/' . RDSCO_PD_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body ) ) {
			$message = is_array( $body ) && isset( $body['message'] ) ? $body['message'] : 'HTTP ' . $code;
			return new WP_Error( 'rdsco_pd_github', $message, array( 'status' => $code ) );
		}
		return $body;
	}

	/**
	 * Reads the latest release (or, without releases, the newest tag).
	 *
	 * @return array|WP_Error
	 */
	private function fetch_release() {
		$release = $this->api( '/releases/latest' );
		if ( ! is_wp_error( $release ) ) {
			$package = '';
			$has_token = '' !== (string) RDSCO_PD_Settings::get( 'github_token' );
			if ( ! $has_token ) {
				foreach ( (array) ( $release['assets'] ?? array() ) as $asset ) {
					if ( self::ASSET_NAME === ( $asset['name'] ?? '' ) ) {
						$package = $asset['browser_download_url'];
						break;
					}
				}
			}
			if ( '' === $package ) {
				$package = (string) ( $release['zipball_url'] ?? '' );
			}
			return array(
				'version'   => ltrim( (string) $release['tag_name'], 'vV' ),
				'tag'       => (string) $release['tag_name'],
				'package'   => $package,
				'url'       => (string) ( $release['html_url'] ?? '' ),
				'published' => (string) ( $release['published_at'] ?? '' ),
				'body'      => (string) ( $release['body'] ?? '' ),
			);
		}

		$status = $release->get_error_data();
		if ( ! is_array( $status ) || 404 !== ( $status['status'] ?? 0 ) ) {
			return $release;
		}

		// No releases yet: fall back to the newest tag.
		$tags = $this->api( '/tags' );
		if ( is_wp_error( $tags ) ) {
			return $tags;
		}
		if ( empty( $tags[0]['name'] ) ) {
			return new WP_Error( 'rdsco_pd_github', __( 'No releases or tags found on GitHub yet.', 'rdsco-pro-discount' ) );
		}
		usort(
			$tags,
			static function ( $a, $b ) {
				return version_compare( ltrim( $b['name'], 'vV' ), ltrim( $a['name'], 'vV' ) );
			}
		);
		return array(
			'version'   => ltrim( $tags[0]['name'], 'vV' ),
			'tag'       => $tags[0]['name'],
			'package'   => (string) $tags[0]['zipball_url'],
			'url'       => 'https://github.com/' . RDSCO_PD_GITHUB_REPO . '/releases',
			'published' => '',
			'body'      => '',
		);
	}

	/**
	 * Update entry in the format WordPress expects.
	 *
	 * @param array $release Release.
	 * @return object
	 */
	private function update_item( array $release ) {
		return (object) array(
			'id'            => 'github.com/' . RDSCO_PD_GITHUB_REPO,
			'slug'          => self::slug(),
			'plugin'        => RDSCO_PD_BASENAME,
			'new_version'   => $release['version'],
			'url'           => 'https://github.com/' . RDSCO_PD_GITHUB_REPO,
			'package'       => $release['package'],
			'icons'         => array(
				'1x' => RDSCO_PD_URL . 'assets/images/icon.webp',
				'2x' => RDSCO_PD_URL . 'assets/images/icon.webp',
			),
			'banners'       => array(),
			'tested'        => get_bloginfo( 'version' ),
			'requires_php'  => '7.4',
			'compatibility' => new stdClass(),
		);
	}

	/**
	 * Adds our update (or "up to date") every time WordPress reads the transient.
	 *
	 * @param mixed $transient Update transient.
	 * @return mixed
	 */
	public function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$release = $this->get_release();
		if ( ! $release || empty( $release['version'] ) ) {
			return $transient;
		}
		$item = $this->update_item( $release );
		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = array();
		}
		if ( version_compare( $release['version'], RDSCO_PD_VERSION, '>' ) && '' !== $release['package'] ) {
			$transient->response[ RDSCO_PD_BASENAME ] = $item;
			unset( $transient->no_update[ RDSCO_PD_BASENAME ] );
		} else {
			$transient->no_update[ RDSCO_PD_BASENAME ] = $item;
			unset( $transient->response[ RDSCO_PD_BASENAME ] );
		}
		return $transient;
	}

	/**
	 * "View details" popup on the Plugins screen.
	 *
	 * @param false|object|array $result Result.
	 * @param string             $action API action.
	 * @param object             $args   Arguments.
	 * @return false|object|array
	 */
	public function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::slug() !== $args->slug ) {
			return $result;
		}
		$release   = $this->get_release();
		$version   = $release ? $release['version'] : RDSCO_PD_VERSION;
		$changelog = $release && '' !== $release['body'] ? '<pre style="white-space:pre-wrap">' . esc_html( $release['body'] ) . '</pre>' : esc_html__( 'See the releases page on GitHub.', 'rdsco-pro-discount' );
		return (object) array(
			'name'          => 'RDSCO WooCommerce Pro Discount',
			'slug'          => self::slug(),
			'version'       => $version,
			'author'        => '<a href="https://github.com/masoodvahid">Masood Vahid</a>',
			'homepage'      => 'https://github.com/' . RDSCO_PD_GITHUB_REPO,
			'requires'      => '6.4',
			'requires_php'  => '7.4',
			'tested'        => get_bloginfo( 'version' ),
			'last_updated'  => $release ? $release['published'] : '',
			'download_link' => $release ? $release['package'] : '',
			'sections'      => array(
				'description' => esc_html__( 'Scheduled campaign discounts for WooCommerce: percentage or fixed, per category, tiered by item count or cart amount, product badges and sales reports. A product of Rahkar Digital Sharif.', 'rdsco-pro-discount' ),
				'changelog'   => $changelog,
			),
			'icons'         => array( '1x' => RDSCO_PD_URL . 'assets/images/icon.webp' ),
		);
	}

	/**
	 * GitHub zips extract to "owner-repo-hash"; rename to the installed folder.
	 *
	 * @param string      $source        Extracted folder.
	 * @param string      $remote_source Parent folder.
	 * @param WP_Upgrader $upgrader      Upgrader.
	 * @param array       $hook_extra    Extra data.
	 * @return string|WP_Error
	 */
	public function fix_folder_name( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;
		unset( $upgrader );
		if ( empty( $hook_extra['plugin'] ) || RDSCO_PD_BASENAME !== $hook_extra['plugin'] ) {
			return $source;
		}
		$target = trailingslashit( $remote_source ) . self::slug() . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $target ) ) {
			return $source;
		}
		if ( $wp_filesystem && $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $target ), true ) ) {
			return $target;
		}
		return new WP_Error( 'rdsco_pd_rename', __( 'Could not rename the update folder.', 'rdsco-pro-discount' ) );
	}

	/**
	 * Sends the token with GitHub API downloads, when one is set.
	 *
	 * @param array  $args HTTP args.
	 * @param string $url  URL.
	 * @return array
	 */
	public function auth_header( $args, $url ) {
		$token = (string) RDSCO_PD_Settings::get( 'github_token' );
		if ( '' !== $token && 0 === strpos( $url, 'https://api.github.com/repos/' . RDSCO_PD_GITHUB_REPO . '/zipball' ) ) {
			$args['headers']                  = isset( $args['headers'] ) ? (array) $args['headers'] : array();
			$args['headers']['Authorization'] = 'Bearer ' . $token;
		}
		return $args;
	}

	/**
	 * Automatic updates, when turned on in the settings.
	 *
	 * @param bool|null $update Current decision.
	 * @param object    $item   Update item.
	 * @return bool|null
	 */
	public function auto_update( $update, $item ) {
		if ( isset( $item->plugin ) && RDSCO_PD_BASENAME === $item->plugin && RDSCO_PD_Settings::get( 'auto_update' ) ) {
			return true;
		}
		return $update;
	}

	/**
	 * Forgets the cached release after our plugin is updated.
	 *
	 * @param WP_Upgrader $upgrader Upgrader.
	 * @param array       $extra    Extra data.
	 */
	public function after_upgrade( $upgrader, $extra ) {
		unset( $upgrader );
		$plugins = isset( $extra['plugins'] ) ? (array) $extra['plugins'] : ( isset( $extra['plugin'] ) ? array( $extra['plugin'] ) : array() );
		if ( in_array( RDSCO_PD_BASENAME, $plugins, true ) ) {
			delete_option( self::CACHE_OPTION );
		}
	}

	/**
	 * Asks GitHub now and refreshes WordPress's own update data.
	 *
	 * @return array|null Release.
	 */
	public function check_now() {
		$release = $this->get_release( true );
		delete_site_transient( 'update_plugins' );
		wp_clean_plugins_cache( false );
		return $release;
	}

	/**
	 * "Check for updates" link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$check = wp_nonce_url( admin_url( 'admin-post.php?action=rdsco_pd_check_update&back=plugins' ), 'rdsco_pd_check_update' );
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=rdsco-pd-settings' ) ) . '">' . esc_html__( 'Settings', 'rdsco-pro-discount' ) . '</a>' );
		$links[] = '<a href="' . esc_url( $check ) . '">' . esc_html__( 'Check for updates', 'rdsco-pro-discount' ) . '</a>';
		return $links;
	}

	/**
	 * Handles the "Check now" buttons.
	 */
	public function handle_check_now() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to update plugins.', 'rdsco-pro-discount' ) );
		}
		check_admin_referer( 'rdsco_pd_check_update' );
		$this->check_now();
		$back = isset( $_GET['back'] ) ? sanitize_key( wp_unslash( $_GET['back'] ) ) : '';
		$urls = array(
			'plugins'   => admin_url( 'plugins.php' ),
			'dashboard' => admin_url( 'admin.php?page=rdsco-pd' ),
		);
		$url = $urls[ $back ] ?? admin_url( 'admin.php?page=rdsco-pd-settings' );
		wp_safe_redirect( add_query_arg( 'rdsco_pd_checked', 1, $url ) );
		exit;
	}

	/**
	 * Update status for the admin pages.
	 *
	 * @return array Keys: installed, latest, checked, error, has_update, update_url, release_url.
	 */
	public function status() {
		$cache   = $this->cache();
		$release = $cache['release'];
		$latest  = $release ? $release['version'] : '';
		$has     = $latest && version_compare( $latest, RDSCO_PD_VERSION, '>' );
		return array(
			'installed'   => RDSCO_PD_VERSION,
			'latest'      => $latest,
			'checked'     => (int) $cache['checked'],
			'error'       => (string) $cache['error'],
			'has_update'  => $has,
			'update_url'  => $has ? wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( RDSCO_PD_BASENAME ) ), 'upgrade-plugin_' . RDSCO_PD_BASENAME ) : '',
			'release_url' => $release ? $release['url'] : 'https://github.com/' . RDSCO_PD_GITHUB_REPO . '/releases',
			'body'        => $release ? $release['body'] : '',
		);
	}

	/**
	 * URL of the "Check now" action.
	 *
	 * @param string $back Where to return: settings|dashboard|plugins.
	 * @return string
	 */
	public static function check_url( $back = 'settings' ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=rdsco_pd_check_update&back=' . $back ), 'rdsco_pd_check_update' );
	}
}
