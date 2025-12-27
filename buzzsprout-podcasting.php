<?php
/*
Plugin Name: Buzzsprout Podcasting
Plugin URI: http://www.buzzsprout.com/wordpress
Description: Automatically import and manage podcast episodes from Buzzsprout RSS feeds. Supports multiple feeds, creates podcast post types with episode metadata, and syncs episodes hourly. Each RSS feed creates a podcast category automatically with podcast image and description. Includes migration logging and manual sync options.
Version: 1.9.0
Author: Buzzsprout
Author URI: http://www.buzzsprout.com
*/

class Buzzsprout_Podcasting{

	const PLUGIN_NAME = 'Buzzsprout Podcasting';
	const PLUGIN_SLUG = 'buzzsprout-podcasting';
	const PLUGIN_TEXT_DOMAIN = 'buzzsprout-podcasting-domain';
	const PLUGIN_VERSION = 1.9;
	const LOG_OPTION = 'buzzsprout-podcasting-logs';
	const CRON_HOOK = 'buzzsprout_podcasting_sync_feeds';

	/**
	 * @desc Initializes the plugin
	 *
	 */
	public static function initialize(){
		// Register post type and taxonomy directly (we're already in init hook)
		self::register_podcast_post_type();
		self::register_podcast_category_taxonomy();
		
		// Original functionality
		add_filter( 'media_upload_tabs', array( __CLASS__, 'register_media_tab' ) );
		add_action( 'media_upload_buzzsprout_podcasting', array( __CLASS__, 'add_media_tab' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_options_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
		add_action( 'admin_print_styles-media-upload-popup', array( __CLASS__, 'enqueue_media_tab_style' ) );
		add_action('admin_notices', array( __CLASS__, 'buzzsprout_admin_notice' ) );
		add_shortcode('buzzsprout', array( __CLASS__, 'buzzsprout_shortcode_handler' ) );
		
		// Migration and cron
		add_action( 'admin_init', array( __CLASS__, 'schedule_cron' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'sync_all_feeds' ) );
		
		// Activation/Deactivation hooks
		register_activation_hook( __FILE__, array( __CLASS__, 'activate' ) );
		register_deactivation_hook( __FILE__, array( __CLASS__, 'deactivate' ) );
	}

	/**
	 * @desc Registers the Buzzsprout Podcasting media tab
	 * @param array $tabs All media tabs
	 * @return array All media tabs including the newly added Buzzsprout Podcasting
	 */
	public static function register_media_tab($tabs) {
	    $new_tab = array( 'buzzsprout_podcasting' => __( 'Buzzsprout Podcasting', self::PLUGIN_TEXT_DOMAIN ) );
	    return array_merge( $tabs, $new_tab );
	}

	/**
	 * @desc    Adds the media tab
	 * @return  wp_iframe()
	 */
	public static function add_media_tab(){
		return wp_iframe( array( __CLASS__, 'media_tab_content' ) );
	}

	/**
	 * @desc    Enqueue scripts to be used throughout the admin pages
	 * @return  void
	 */
	public static function enqueue_scripts(){
		wp_enqueue_style( 'buzzsprout-podcasting-admin', plugins_url( '/css/admin.css', __FILE__ ), false, self::PLUGIN_VERSION );
		wp_enqueue_script( 'buzzsprout-podcasting-admin', plugins_url('/js/admin-onload.js', __FILE__ ), array( 'jquery', 'media-upload' ) );
	}

	/**
	 * @desc    Enqueue styles and scripts to use for the media upload thickbox
	 * @return  void
	 */
	public static function enqueue_media_tab_style(){
		wp_enqueue_style( 'buzzsprout-podcasting-admin', plugins_url( '/css/admin.css', __FILE__ ), false, self::PLUGIN_VERSION );
		wp_enqueue_script( 'buzzsprout-podcasting-box', plugins_url('/js/box.js', __FILE__ ), array( 'jquery' ) );
	}

	/**
	 * @desc    Content for the Buzzsprout Podcasting media tab within the media uploader thickbox
	 * @return  mixed Media tab content
	 */
	public static function media_tab_content(){
		media_upload_header();
		$buzzsprout_options = get_option( self::PLUGIN_SLUG ); ?>
		<div class="box">
			<div style="float:right;">
				<p style="margin-top: 0;"><strong>Enjoying the Buzzsprout Plugin?</strong><br>Your <a href="https://wordpress.org/support/view/plugin-reviews/buzzsprout-podcasting" target="_blank">ratings and reviews</a> are much appreciated!</p>
			</div>
		<?php 
		// Get feeds - support both old and new format
		$feeds = array();
		if ( isset( $buzzsprout_options['feeds'] ) && is_array( $buzzsprout_options['feeds'] ) ) {
			$feeds = $buzzsprout_options['feeds'];
		} elseif ( isset( $buzzsprout_options['feed-uri'] ) && ! empty( $buzzsprout_options['feed-uri'] ) ) {
			$feeds[] = array( 'url' => $buzzsprout_options['feed-uri'] );
		}

		if ( empty( $feeds ) || ! $buzzsprout_options ): ?>
			<p class="major-info error"><?php printf( __( 'You have not specified a valid Buzzsprout feed URL yet. Please use the form under %s %s to do so.', self::PLUGIN_TEXT_DOMAIN ), __( self::PLUGIN_NAME ),'<a href="' . admin_url( 'options-general.php?page=buzzsprout-podcasting' ) . '" target="_blank">' . __( 'Settings page', self::PLUGIN_TEXT_DOMAIN ).'</a>' ); ?></p>
		<?php else:
			// Use first valid feed for media tab (legacy functionality)
			$feed_url = '';
			foreach ( $feeds as $feed ) {
				if ( isset( $feed['url'] ) && self::is_feed_valid( $feed['url'] ) ) {
					$feed_url = $feed['url'];
					break;
				}
			}

			if ( empty( $feed_url ) ): ?>
				<p class="major-info error"><?php printf(__('A valid Buzzsprout feed URL cannot be found. Please use the form under %s to update your settings.', self::PLUGIN_TEXT_DOMAIN), '<a href="'.admin_url('options-general.php?page=buzzsprout-podcasting').'">'.__('Settings', self::PLUGIN_TEXT_DOMAIN).'</a>'); ?></p>
			<?php else:
				$rss = fetch_feed( $feed_url.'?'.strtotime("now") );

				// MIME type can throw errors inside fetch_feed.
				// Use SimplePie class directly to force feed.
				if ( is_wp_error( $rss ) ) {
					$rss = new SimplePie();
					$rss->set_feed_url($feed_url.'?'.strtotime("now"));
					$rss->force_feed(true); // Force feed to fix MIME type errors
					$rss->init();
					$rss->handle_content_type();
				}

				$number_episodes = isset( $buzzsprout_options['number-episodes'] ) ? $buzzsprout_options['number-episodes'] : 5;
				$maxitems = $rss->get_item_quantity($number_episodes);
				$items = $rss->get_items( 0, $maxitems ); ?>
				<h2><?php _e( 'Select an Episode', self::PLUGIN_TEXT_DOMAIN ); ?></h2>
				<ul>
				<?php if ($maxitems == 0): ?>
					<li class="error"><?php _e( 'No feed items can be retrieved.', self::PLUGIN_TEXT_DOMAIN ); ?></li>
				<?php else: ?>
				<?php foreach ( $items as $item ): // Loop through each feed item and display each item as a hyperlink. ?>
					<li>
						<a class="buzzp-item" href="#" title="<?php echo esc_attr( __('Click to add this episode into the post', self::PLUGIN_TEXT_DOMAIN ) ); ?>" data-short-tag="<?php echo self::buzzsprout_item_create_short_tag($item->get_enclosure()->get_link(), isset($buzzsprout_options['include-flash']) ? $buzzsprout_options['include-flash'] : false); ?>"><?php echo $item->get_title(); ?></a>
					</li>
				<?php endforeach; ?>
				<?php endif; ?>
				</ul>
			<?php endif; ?>
		<?php endif; ?>
		</div><?php
	}

	/**
	 * @desc    Adds the Buzzsprout Podcasting Options menu item
	 * @return  void
	 */
	public static function add_options_page(){
		add_options_page(self::PLUGIN_NAME, self::PLUGIN_NAME, 'manage_options', self::PLUGIN_SLUG, array(__CLASS__, 'options_page_content'));
	}

	/**
	 * @desc    Registers the settings, settings section, and settings fields for the Buzzsprout Options page
	 * @return  void
	 */
	public static function register_settings(){
		register_setting( self::PLUGIN_SLUG, self::PLUGIN_SLUG, array( __CLASS__, 'buzzsprout_options_validate' ) );
		add_settings_section( 'buzzsprout_settings', __( 'Buzzsprout Settings', self::PLUGIN_TEXT_DOMAIN ), array( __CLASS__, 'buzzsprout_settings_section_cb'), self::PLUGIN_SLUG );
		add_settings_field( 'buzzsprout_feeds', __( 'Podcast RSS Feeds', self::PLUGIN_TEXT_DOMAIN ), array( __CLASS__, 'buzzsprout_feeds_cb' ), self::PLUGIN_SLUG, 'buzzsprout_settings' );
		add_settings_field( 'buzzsprout_feed_address', __( 'Buzzsprout feed address (URL)', self::PLUGIN_TEXT_DOMAIN ), array( __CLASS__, 'buzzsprout_feed_address_cb' ), self::PLUGIN_SLUG, 'buzzsprout_settings' );
		add_settings_field( 'buzzsprout_include_flash', __( 'Include audio player?', self::PLUGIN_TEXT_DOMAIN ), array( __CLASS__, 'buzzsprout_include_flash_cb' ), self::PLUGIN_SLUG, 'buzzsprout_settings' );
		add_settings_field( 'buzzsprout_number_episodes', __( 'Number of Episodes to return', self::PLUGIN_TEXT_DOMAIN ), array( __CLASS__, 'buzzsprout_number_episodes_cb' ), self::PLUGIN_SLUG, 'buzzsprout_settings' );
	}

	/**
	 * @desc    Displays the Buzzsprout Podcasting Options page content
	 * @return  mixed Options page content
	 */
	public static function options_page_content(){ ?>
	<div class="wrap buzzp">
		<div id="icon-options-buzzp" class="icon32"></div>
		<h2><?php _e( self::PLUGIN_NAME, self::PLUGIN_TEXT_DOMAIN )?></h2>
		<p><?php _e("Buzzsprout is the only solution you need for publishing, hosting, promoting and tracking your podcast on the web. It eliminates the hassles and technical know-how required with self-managed podcast publishing. Whether you're just starting out or have been podcasting for years, Buzzsprout is the easiest way to get your podcast online.", self::PLUGIN_TEXT_DOMAIN); ?></p>
		<p><?php printf(__('You can learn more about Buzzsprout and create your own FREE account at %s.', self::PLUGIN_TEXT_DOMAIN ), '<a href="http://www.buzzsprout.com" target="_blank">http://www.buzzsprout.com</a>'); ?></p>
		<form action="options.php" method="post">
			<?php settings_fields(self::PLUGIN_SLUG); ?>
			<?php do_settings_sections(self::PLUGIN_SLUG); ?>
			<p class="submit">
				<input class="button-primary" name="submit" type="submit" value="<?php echo( esc_attr( __( 'Save Changes', self::PLUGIN_TEXT_DOMAIN) ) ); ?>" />
			</p>
		</form>

		<h3><?php _e('Migration & Sync', self::PLUGIN_TEXT_DOMAIN)?></h3>
		<p>
			<?php _e('Episodes are automatically synced from your RSS feeds every hour. You can also manually trigger a sync:', self::PLUGIN_TEXT_DOMAIN); ?>
			<button type="button" class="button" id="buzzsprout-manual-sync"><?php _e('Sync Now', self::PLUGIN_TEXT_DOMAIN); ?></button>
			<span id="buzzsprout-sync-status"></span>
		</p>

		<h3><?php _e('Migration Logs', self::PLUGIN_TEXT_DOMAIN)?></h3>
		<?php self::display_logs(); ?>

		<h3><?php _e('How the Buzzsprout Podcasting Plugin Works', self::PLUGIN_TEXT_DOMAIN)?></h3>

		<p class="how-it-works">
			<?php _e( 'The Buzzsprout Podcasting plugin makes embedding podcast episodes into your blog posts a breeze. Please see our <a href="https://www.buzzsprout.com/help/27" target="_blank"><strong>WP Plugin Help Section</strong></a> for instructions, screenshots, and videos.', self::PLUGIN_TEXT_DOMAIN ); ?>
		</p>
	</div>
	<script>
	jQuery(document).ready(function($) {
		$('#buzzsprout-manual-sync').on('click', function() {
			var $button = $(this);
			var $status = $('#buzzsprout-sync-status');
			$button.prop('disabled', true);
			$status.html('<?php _e('Syncing...', self::PLUGIN_TEXT_DOMAIN); ?>');
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'buzzsprout_manual_sync',
					nonce: '<?php echo wp_create_nonce('buzzsprout_manual_sync'); ?>'
				},
				success: function(response) {
					$status.html('<?php _e('Sync completed!', self::PLUGIN_TEXT_DOMAIN); ?>');
					setTimeout(function() {
						location.reload();
					}, 2000);
				},
				error: function() {
					$status.html('<?php _e('Sync failed. Please try again.', self::PLUGIN_TEXT_DOMAIN); ?>');
					$button.prop('disabled', false);
				}
			});
		});
	});
	</script>
	<?php
	}

	/**
	 * @desc    Validates the buzzsprout options settings
	 * @param   $input Array of the buzzsprout_podcasting_options
	 * @return  array Clean array of the buzzsprout podcasting options
	 */
	public static function buzzsprout_options_validate($input){
		$new_input = array();
		
		// Handle multiple feeds
		if ( isset( $input['feeds'] ) && is_array( $input['feeds'] ) ) {
			$validated_feeds = array();
			foreach ( $input['feeds'] as $feed ) {
				if ( isset( $feed['url'] ) && ! empty( trim( $feed['url'] ) ) ) {
					$url = esc_url_raw( strip_tags( $feed['url'] ) );
					if ( self::is_feed_valid( $url ) ) {
						$validated_feeds[] = array( 'url' => $url );
					}
				}
			}
			$new_input['feeds'] = $validated_feeds;
		}
		
		// Legacy single feed support
		if ( isset( $input['feed-uri'] ) ) {
			$new_input['feed-uri'] = esc_url_raw( strip_tags( $input['feed-uri'] ) );
		}
		
		$new_input['include-flash'] = ( isset( $input['include-flash'] ) && $input['include-flash'] == 'on' ) ? true : false;
		$new_input['number-episodes'] = isset( $input['number-episodes'] ) ? strip_tags( $input['number-episodes'] ) : 5;
		
		return $new_input;
	}

	/**
	 * @desc    Adds a description to the Buzzsprout Settings section on the Buzzsprout Podcasting Options page
	 * @return  void
	 */
	public static function buzzsprout_settings_section_cb(){
		return '';
	}

	/**
	 * @desc    Displays the multiple feeds input for the Buzzsprout Podcasting Options page
	 * @return  void
	 */
	public static function buzzsprout_feeds_cb(){
		$buzzsprout_options = get_option(self::PLUGIN_SLUG);
		$feeds = array();
		
		// Support both old and new format
		if ( isset( $buzzsprout_options['feeds'] ) && is_array( $buzzsprout_options['feeds'] ) ) {
			$feeds = $buzzsprout_options['feeds'];
		} elseif ( isset( $buzzsprout_options['feed-uri'] ) && ! empty( $buzzsprout_options['feed-uri'] ) ) {
			$feeds[] = array( 'url' => $buzzsprout_options['feed-uri'] );
		}
		
		// Ensure at least one empty feed field
		if ( empty( $feeds ) ) {
			$feeds[] = array( 'url' => '' );
		}
		?>
		<div id="buzzsprout-feeds-container">
			<?php foreach ( $feeds as $index => $feed ): ?>
			<div class="buzzsprout-feed-row" style="margin-bottom: 10px;">
				<input type="text" 
					name="<?php echo esc_attr( self::PLUGIN_SLUG.'[feeds]['.$index.'][url]'); ?>" 
					value="<?php echo esc_attr( isset( $feed['url'] ) ? $feed['url'] : '' ); ?>" 
					placeholder="https://feeds.buzzsprout.com/XXXXX.rss"
					style="width: 400px;" />
				<button type="button" class="button buzzsprout-remove-feed" style="margin-left: 5px;"><?php _e('Remove', self::PLUGIN_TEXT_DOMAIN); ?></button>
			</div>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button" id="buzzsprout-add-feed" style="margin-top: 10px;"><?php _e('Add Another Feed', self::PLUGIN_TEXT_DOMAIN); ?></button>
		<p class="description">
			<?php printf( __('%s, then click on iTunes &amp; Directories > RSS Feed. Each feed will create a podcast category automatically.', self::PLUGIN_TEXT_DOMAIN ), '<a href="http://www.buzzsprout.com/login" target="_blank">'.__('Login to your account', self::PLUGIN_TEXT_DOMAIN).'</a>'); ?>
		</p>
		<script>
		jQuery(document).ready(function($) {
			var feedIndex = <?php echo count( $feeds ); ?>;
			
			$('#buzzsprout-add-feed').on('click', function() {
				var row = $('<div class="buzzsprout-feed-row" style="margin-bottom: 10px;">' +
					'<input type="text" name="<?php echo esc_js( self::PLUGIN_SLUG ); ?>[feeds][' + feedIndex + '][url]" value="" placeholder="https://feeds.buzzsprout.com/XXXXX.rss" style="width: 400px;" />' +
					'<button type="button" class="button buzzsprout-remove-feed" style="margin-left: 5px;"><?php echo esc_js( __( 'Remove', self::PLUGIN_TEXT_DOMAIN ) ); ?></button>' +
					'</div>');
				$('#buzzsprout-feeds-container').append(row);
				feedIndex++;
			});
			
			$(document).on('click', '.buzzsprout-remove-feed', function() {
				if ($('.buzzsprout-feed-row').length > 1) {
					$(this).closest('.buzzsprout-feed-row').remove();
				} else {
					alert('<?php echo esc_js( __( 'You must have at least one feed.', self::PLUGIN_TEXT_DOMAIN ) ); ?>');
				}
			});
		});
		</script>
		<?php
	}

	/**
	 * @desc    Displays the feed address input for the Buzzsprout Podcasting Options page (legacy)
	 * @return  void
	 */
	public static function buzzsprout_feed_address_cb(){
		// This field is kept for backward compatibility but hidden
		$buzzsprout_options = get_option(self::PLUGIN_SLUG);
		?>
			<input type="hidden" name="<?php echo esc_attr( self::PLUGIN_SLUG.'[feed-uri]'); ?>" value="<?php echo esc_attr( isset( $buzzsprout_options['feed-uri'] ) ? $buzzsprout_options['feed-uri'] : '' ); ?>" />
		<?php
	}

	/**
	 * @desc    Displays the include flash input for the Buzzsprout Podcasting Options page
	 * @return  void
	 */
	public static function buzzsprout_include_flash_cb(){
		$buzzsprout_options = get_option(self::PLUGIN_SLUG); ?>
		<input type="checkbox" name="<?php echo esc_attr( self::PLUGIN_SLUG.'[include-flash]'); ?>" <?php checked($buzzsprout_options['include-flash']); ?> /> Yes
		<?php
	}

	/**
	 * @desc    Displays the number episodes select box for the Buzzsprout Podcasting Options page
	 * @return  void
	 */
	public static function buzzsprout_number_episodes_cb(){
		$buzzsprout_options = get_option(self::PLUGIN_SLUG); ?>
		<p>
			<select name="<?php echo esc_attr( self::PLUGIN_SLUG.'[number-episodes]'); ?>">
			<?php	for ($i = 5; $i < 21; $i += 5):
					printf('<option value="%s"%s>%s</option>%s', $i, selected($buzzsprout_options['number-episodes'], $i), $i, PHP_EOL);
				endfor;
				printf('<option value="%s"%s>%s</option>%s', 9999, selected($buzzsprout_options['number-episodes'], 9999), __('All', self::PLUGIN_TEXT_DOMAIN), PHP_EOL); ?>
			</select>
			<br class="clear" />
		</p><?php
	}

	/**
	 * @desc
	 * @param string $url
	 * @return bool Is valid or not
	 */
	public static function is_feed_valid($url){
		if (!trim($url)) return false;
		return preg_match('|^http(s)?://(feeds\.)?buzzsprout\.com/[0-9]+\.rss$|i', $url);
	}

	/**
	 * @desc Gets the subcription ID (from the RSS URL)
	 *
	 * @param mixed $feed_uri
	 * @return mixed
	 */
	public static function get_subscription_id($feed_uri = false){

	    // if a feed URI is not provided, try getting it from DB
	    if (!$feed_uri){
		$buzzsprout_options = get_option(self::PLUGIN_SLUG);

		if(!$buzzsprout_options)
			return false;

		// Support both old and new format
		if ( isset( $buzzsprout_options['feeds'] ) && is_array( $buzzsprout_options['feeds'] ) && ! empty( $buzzsprout_options['feeds'] ) ) {
			$feed_uri = $buzzsprout_options['feeds'][0]['url'];
		} elseif ( isset( $buzzsprout_options['feed-uri'] ) ) {
			$feed_uri = $buzzsprout_options['feed-uri'];
		} else {
			return false;
		}
	    }

	    if (!preg_match_all('|^https?://(feeds\.)?buzzsprout\.com/([0-9]+)\.rss$|i', $feed_uri, $matches)) return false;
	    return isset($matches[2][0]) ? $matches[2][0] : false;
	}

	/**
	 * @desc Handles the [buzzsprout] shortcode
	 *
	 * @param mixed $atts
	 * @return The parsed HTML
	 */
	public static function buzzsprout_shortcode_handler($atts){
	    extract(shortcode_atts(array(
		'episode'   => 0,
		'player'    => 'true',
	    ), $atts));

			$episode = sanitize_key($episode);
			$subscription_id = sanitize_key(self::get_subscription_id());
			$player_code = $player !== 'false' ? 'player=small' : '';

	    // as player=true is preferred, we only disable player if the value is exclusively 'false'
      $parsed_html = sprintf(
				'<div id="buzzsprout-player-%s"></div>
				 <script src="https://www.buzzsprout.com/%s/%s.js?container_id=buzzsprout-player-%s&amp;%s" type="text/javascript" charset="utf-8"></script>',
				esc_attr($episode),
				esc_attr($subscription_id),
				esc_attr($episode),
				esc_attr($episode),
				esc_attr($player_code)
		);

	    return $parsed_html;
	}

	/**
	 * Create a short tag to add into the post
	 *
	 * @param string Link of the buzz media file
	 * @param mixed Whether player should be enabled
	 */
	public static function buzzsprout_item_create_short_tag($buzz_item_link, $player){
	    // http://www.buzzsprout.com/96/1917-ep-9-rams-vs-titans.mp3
        if (!preg_match_all('|(buzzsprout\.com)/[0-9]+/episodes/([0-9]+).*|i', $buzz_item_link, $matches)) return false;

        if (!isset($matches[2][0])) return false;

        $tag = sprintf("[buzzsprout episode='%s' player='%s']", trim($matches[2][0]), $player ? 'true' : 'false');
		return $tag;
	}

	/**
	 * @desc Check if the feed provided is valid and if so, the Settings updated message will be displayed, if not, the Invalid Buzzsprout Feed URL error message will be displayed.
	 *
	 */
	public static function buzzsprout_admin_notice(){
		global $pagenow;
		if ($pagenow == 'options-general.php' && $_GET['page'] == self::PLUGIN_SLUG) {
			if ( (isset($_GET['updated']) && $_GET['updated'] == 'true') || (isset($_GET['settings-updated']) && $_GET['settings-updated'] == 'true') ) {

				$errors = get_settings_errors();

				$buzzsprout_options = get_option( self::PLUGIN_SLUG );
				// Check all feeds if multiple feeds exist
				if (isset($buzzsprout_options['feeds']) && is_array($buzzsprout_options['feeds'])) {
					$has_invalid = false;
					foreach ($buzzsprout_options['feeds'] as $feed) {
						if (!self::is_feed_valid($feed['url'])) {
							$has_invalid = true;
							break;
						}
					}
					if ($has_invalid) {
						$error_message = __('One or more invalid Buzzsprout Feed URLs detected');
						add_settings_error('general', 'settings_updated', $error_message, 'error');
					} else {
						$original_message = isset($errors[0]['message']) ? $errors[0]['message'] : __('Settings saved.');
						add_settings_error('general', 'settings_updated', $original_message, 'updated');
					}
				} elseif(!self::is_feed_valid($buzzsprout_options['feed-uri'])){
					$buzzsprout_options['feed-uri'] = '';
					update_option(self::PLUGIN_SLUG, $buzzsprout_options);
					$error_message = __('Invalid Buzzsprout Feed URL');
					add_settings_error('general', 'settings_updated', $error_message, 'error');
				} else {
					$original_message = isset($errors[0]['message']) ? $errors[0]['message'] : __('Settings saved.');
					add_settings_error('general', 'settings_updated', $original_message, 'updated');
				}
			}
		}
	}

	/**
	 * @desc Register podcast post type
	 * @return void
	 */
	public static function register_podcast_post_type() {
		$labels = array(
			'name'               => _x( 'Podcasts', 'post type general name', self::PLUGIN_TEXT_DOMAIN ),
			'singular_name'      => _x( 'Podcast', 'post type singular name', self::PLUGIN_TEXT_DOMAIN ),
			'menu_name'          => _x( 'Podcasts', 'admin menu', self::PLUGIN_TEXT_DOMAIN ),
			'name_admin_bar'     => _x( 'Podcast', 'add new on admin bar', self::PLUGIN_TEXT_DOMAIN ),
			'add_new'            => _x( 'Add New', 'podcast', self::PLUGIN_TEXT_DOMAIN ),
			'add_new_item'       => __( 'Add New Podcast Episode', self::PLUGIN_TEXT_DOMAIN ),
			'new_item'           => __( 'New Podcast Episode', self::PLUGIN_TEXT_DOMAIN ),
			'edit_item'          => __( 'Edit Podcast Episode', self::PLUGIN_TEXT_DOMAIN ),
			'view_item'          => __( 'View Podcast Episode', self::PLUGIN_TEXT_DOMAIN ),
			'all_items'          => __( 'All Podcast Episodes', self::PLUGIN_TEXT_DOMAIN ),
			'search_items'       => __( 'Search Podcast Episodes', self::PLUGIN_TEXT_DOMAIN ),
			'not_found'          => __( 'No podcast episodes found.', self::PLUGIN_TEXT_DOMAIN ),
			'not_found_in_trash' => __( 'No podcast episodes found in Trash.', self::PLUGIN_TEXT_DOMAIN )
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => true,
			'show_in_admin_bar'  => true,
			'menu_icon'          => 'dashicons-microphone',
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'podcast' ),
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => 20,
			'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
			'show_in_rest'       => true,
		);

		register_post_type( 'podcast', $args );
	}

	/**
	 * @desc Register podcast_category taxonomy
	 * @return void
	 */
	public static function register_podcast_category_taxonomy() {
		$labels = array(
			'name'              => _x( 'Podcast Categories', 'taxonomy general name', self::PLUGIN_TEXT_DOMAIN ),
			'singular_name'     => _x( 'Podcast Category', 'taxonomy singular name', self::PLUGIN_TEXT_DOMAIN ),
			'search_items'      => __( 'Search Podcast Categories', self::PLUGIN_TEXT_DOMAIN ),
			'all_items'         => __( 'All Podcast Categories', self::PLUGIN_TEXT_DOMAIN ),
			'parent_item'       => __( 'Parent Podcast Category', self::PLUGIN_TEXT_DOMAIN ),
			'parent_item_colon' => __( 'Parent Podcast Category:', self::PLUGIN_TEXT_DOMAIN ),
			'edit_item'         => __( 'Edit Podcast Category', self::PLUGIN_TEXT_DOMAIN ),
			'update_item'       => __( 'Update Podcast Category', self::PLUGIN_TEXT_DOMAIN ),
			'add_new_item'      => __( 'Add New Podcast Category', self::PLUGIN_TEXT_DOMAIN ),
			'new_item_name'     => __( 'New Podcast Category Name', self::PLUGIN_TEXT_DOMAIN ),
			'menu_name'         => __( 'Categories', self::PLUGIN_TEXT_DOMAIN ),
		);

		$args = array(
			'hierarchical'      => true,
			'labels'            => $labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => 'podcast-category' ),
			'show_in_rest'      => true,
		);

		register_taxonomy( 'podcast_category', array( 'podcast' ), $args );
	}

	/**
	 * @desc Schedule WP Cron for hourly feed sync
	 * @return void
	 */
	public static function schedule_cron() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'hourly', self::CRON_HOOK );
		}
	}

	/**
	 * @desc Activate plugin - schedule cron
	 * @return void
	 */
	public static function activate() {
		self::schedule_cron();
		flush_rewrite_rules();
	}

	/**
	 * @desc Deactivate plugin - unschedule cron
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
		flush_rewrite_rules();
	}

	/**
	 * @desc Sync all RSS feeds
	 * @return void
	 */
	public static function sync_all_feeds() {
		$buzzsprout_options = get_option( self::PLUGIN_SLUG );
		
		if ( ! $buzzsprout_options ) {
			self::log( 'No options found. Skipping sync.', 'warning' );
			return;
		}

		// Support both old single feed and new multiple feeds
		$feeds = array();
		if ( isset( $buzzsprout_options['feeds'] ) && is_array( $buzzsprout_options['feeds'] ) ) {
			$feeds = $buzzsprout_options['feeds'];
		} elseif ( isset( $buzzsprout_options['feed-uri'] ) && ! empty( $buzzsprout_options['feed-uri'] ) ) {
			// Migrate old single feed to new format
			$feeds[] = array( 'url' => $buzzsprout_options['feed-uri'] );
		}

		if ( empty( $feeds ) ) {
			self::log( 'No feeds configured. Skipping sync.', 'warning' );
			return;
		}

		foreach ( $feeds as $feed ) {
			if ( isset( $feed['url'] ) && self::is_feed_valid( $feed['url'] ) ) {
				self::sync_feed( $feed['url'] );
			}
		}
	}

	/**
	 * @desc Sync a single RSS feed and migrate episodes
	 * @param string $feed_url RSS feed URL
	 * @return void
	 */
	public static function sync_feed( $feed_url ) {
		self::log( 'Starting sync for feed: ' . $feed_url, 'info' );

		$rss = fetch_feed( $feed_url . '?' . time() );

		// Handle SimplePie errors
		if ( is_wp_error( $rss ) ) {
			$rss = new SimplePie();
			$rss->set_feed_url( $feed_url . '?' . time() );
			$rss->force_feed( true );
			$rss->init();
			$rss->handle_content_type();
		}

		if ( is_wp_error( $rss ) ) {
			self::log( 'Error fetching feed: ' . $rss->get_error_message(), 'error' );
			return;
		}

		// Get podcast info from feed
		$podcast_title = $rss->get_title();
		$podcast_description = $rss->get_description();
		$podcast_image_url = '';
		
		// Try to get image from feed
		$image = $rss->get_image_url();
		if ( $image ) {
			$podcast_image_url = $image;
		}

		// Create or get podcast category
		$category_term = self::get_or_create_podcast_category( $podcast_title, $podcast_description, $podcast_image_url );

		if ( ! $category_term ) {
			self::log( 'Failed to create/get podcast category for: ' . $podcast_title, 'error' );
			return;
		}

		// Get all items from feed
		$maxitems = $rss->get_item_quantity( 9999 );
		$items = $rss->get_items( 0, $maxitems );

		if ( empty( $items ) ) {
			self::log( 'No episodes found in feed: ' . $feed_url, 'info' );
			return;
		}

		$imported = 0;
		$skipped = 0;
		$errors = 0;

		foreach ( $items as $item ) {
			$result = self::import_episode( $item, $category_term->term_id );
			
			if ( $result === 'imported' ) {
				$imported++;
			} elseif ( $result === 'skipped' ) {
				$skipped++;
			} else {
				$errors++;
			}
		}

		self::log( sprintf( 'Feed sync completed. Imported: %d, Skipped: %d, Errors: %d', $imported, $skipped, $errors ), 'info' );
	}

	/**
	 * @desc Get or create podcast category
	 * @param string $title Category title
	 * @param string $description Category description
	 * @param string $image_url Category image URL
	 * @return WP_Term|false
	 */
	public static function get_or_create_podcast_category( $title, $description = '', $image_url = '' ) {
		if ( empty( $title ) ) {
			return false;
		}

		$slug = sanitize_title( $title );
		$term = get_term_by( 'slug', $slug, 'podcast_category' );

		if ( ! $term ) {
			$term_data = wp_insert_term( $title, 'podcast_category', array(
				'description' => $description,
				'slug' => $slug,
			) );

			if ( is_wp_error( $term_data ) ) {
				self::log( 'Error creating category: ' . $term_data->get_error_message(), 'error' );
				return false;
			}

			$term = get_term( $term_data['term_id'], 'podcast_category' );
		} else {
			// Update description if provided
			if ( ! empty( $description ) ) {
				wp_update_term( $term->term_id, 'podcast_category', array(
					'description' => $description,
				) );
			}
		}

		// Store image URL in term meta
		if ( ! empty( $image_url ) && $term ) {
			update_term_meta( $term->term_id, 'podcast_image_url', esc_url_raw( $image_url ) );
		}

		return $term;
	}

	/**
	 * @desc Import a single episode from RSS item
	 * @param SimplePie_Item $item RSS item
	 * @param int $category_id Category term ID
	 * @return string 'imported', 'skipped', or 'error'
	 */
	public static function import_episode( $item, $category_id ) {
		$episode_title = $item->get_title();
		
		if ( empty( $episode_title ) ) {
			self::log( 'Episode skipped: No title found', 'warning' );
			return 'skipped';
		}

		// Create unique identifier based on title
		$unique_key = sanitize_title( $episode_title );
		
		// Check if episode already exists
		$existing_posts = get_posts( array(
			'post_type' => 'podcast',
			'post_status' => 'any',
			'meta_query' => array(
				array(
					'key' => '_podcast_unique_key',
					'value' => $unique_key,
					'compare' => '=',
				),
			),
			'posts_per_page' => 1,
		) );

		if ( ! empty( $existing_posts ) ) {
			return 'skipped'; // Episode already exists
		}

		// Get episode data
		$episode_description = $item->get_description();
		$episode_date = $item->get_date( 'Y-m-d H:i:s' );
		$episode_guid = $item->get_id();

		// Get enclosure (MP3 URL)
		$enclosure = $item->get_enclosure();
		$mp3_url = '';
		$duration = '';

		if ( $enclosure ) {
			$mp3_url = $enclosure->get_link();
			
			// Try to get duration from enclosure
			$duration_attr = $enclosure->get_duration();
			if ( $duration_attr ) {
				$duration = self::format_duration( $duration_attr );
			}
		}

		// Create post
		$post_data = array(
			'post_title' => $episode_title,
			'post_content' => $episode_description,
			'post_status' => 'publish',
			'post_type' => 'podcast',
			'post_date' => $episode_date,
			'post_date_gmt' => get_gmt_from_date( $episode_date ),
		);

		$post_id = wp_insert_post( $post_data );

		if ( is_wp_error( $post_id ) ) {
			self::log( 'Error creating post for episode: ' . $episode_title . ' - ' . $post_id->get_error_message(), 'error' );
			return 'error';
		}

		// Save meta data
		update_post_meta( $post_id, '_podcast_unique_key', $unique_key );
		update_post_meta( $post_id, '_podcast_episode_mp3_url', esc_url_raw( $mp3_url ) );
		update_post_meta( $post_id, '_podcast_episode_duration', sanitize_text_field( $duration ) );
		update_post_meta( $post_id, '_podcast_episode_guid', sanitize_text_field( $episode_guid ) );

		// Assign category
		wp_set_object_terms( $post_id, array( $category_id ), 'podcast_category' );

		self::log( 'Imported episode: ' . $episode_title, 'info' );
		return 'imported';
	}

	/**
	 * @desc Format duration in seconds to readable format
	 * @param int $seconds Duration in seconds
	 * @return string Formatted duration (HH:MM:SS or MM:SS)
	 */
	public static function format_duration( $seconds ) {
		if ( empty( $seconds ) ) {
			return '';
		}

		$hours = floor( $seconds / 3600 );
		$minutes = floor( ( $seconds % 3600 ) / 60 );
		$secs = $seconds % 60;

		if ( $hours > 0 ) {
			return sprintf( '%02d:%02d:%02d', $hours, $minutes, $secs );
		} else {
			return sprintf( '%02d:%02d', $minutes, $secs );
		}
	}

	/**
	 * @desc Log messages for migration monitoring
	 * @param string $message Log message
	 * @param string $level Log level (info, warning, error)
	 * @return void
	 */
	public static function log( $message, $level = 'info' ) {
		$logs = get_option( self::LOG_OPTION, array() );
		
		$log_entry = array(
			'timestamp' => current_time( 'mysql' ),
			'level' => $level,
			'message' => $message,
		);

		$logs[] = $log_entry;

		// Keep only last 100 log entries
		if ( count( $logs ) > 100 ) {
			$logs = array_slice( $logs, -100 );
		}

		update_option( self::LOG_OPTION, $logs );

		// Also log to WordPress debug log if enabled
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( sprintf( '[Buzzsprout Podcasting] [%s] %s', strtoupper( $level ), $message ) );
		}
	}

	/**
	 * @desc Display migration logs
	 * @return void
	 */
	public static function display_logs() {
		$logs = get_option( self::LOG_OPTION, array() );
		
		if ( empty( $logs ) ) {
			echo '<p>' . __( 'No logs available yet.', self::PLUGIN_TEXT_DOMAIN ) . '</p>';
			return;
		}

		// Reverse to show newest first
		$logs = array_reverse( $logs );
		$logs = array_slice( $logs, 0, 20 ); // Show last 20 entries

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr>';
		echo '<th>' . __( 'Timestamp', self::PLUGIN_TEXT_DOMAIN ) . '</th>';
		echo '<th>' . __( 'Level', self::PLUGIN_TEXT_DOMAIN ) . '</th>';
		echo '<th>' . __( 'Message', self::PLUGIN_TEXT_DOMAIN ) . '</th>';
		echo '</tr></thead>';
		echo '<tbody>';

		foreach ( $logs as $log ) {
			$level_class = 'info';
			if ( $log['level'] === 'error' ) {
				$level_class = 'error';
			} elseif ( $log['level'] === 'warning' ) {
				$level_class = 'warning';
			}

			echo '<tr>';
			echo '<td>' . esc_html( $log['timestamp'] ) . '</td>';
			echo '<td><span class="' . esc_attr( $level_class ) . '">' . esc_html( strtoupper( $log['level'] ) ) . '</span></td>';
			echo '<td>' . esc_html( $log['message'] ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}
}
add_action('init', array('Buzzsprout_Podcasting', 'initialize'));

// AJAX handler for manual sync
add_action('wp_ajax_buzzsprout_manual_sync', function() {
	check_ajax_referer('buzzsprout_manual_sync', 'nonce');
	
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'buzzsprout-podcasting-domain' ) ) );
	}
	
	Buzzsprout_Podcasting::sync_all_feeds();
	wp_send_json_success( array( 'message' => __( 'Sync completed successfully.', 'buzzsprout-podcasting-domain' ) ) );
});
