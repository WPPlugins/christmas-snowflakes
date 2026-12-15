<?php
/**
 * Plugin Name:       Christmas Snowflakes
 * Description:       Adds falling snowflakes to your WordPress site with customizable options and shortcode support.
 * Version:           1.2.2
 * Requires at least: 5.0
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Author:            Amit Dholiya
 * Text Domain:       christmas-snowflakes
 * License:           GPLv3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CHRISN_OPTION_KEY', 'chrisn_settings' );

/**
 * Get plugin settings with defaults.
 */
function chrisn_get_settings() {
    $defaults = array(
        'flakes_per_second' => 5,
        'speed_min'         => 5,
        'speed_max'         => 10,
        'color'             => '#ffffff',
        'home_only'         => 0,
        'december_only'     => 1,
        'shortcode_only'    => 0,
    );

    $saved = get_option( CHRISN_OPTION_KEY, array() );

    return wp_parse_args( $saved, $defaults );
}

/**
 * Determine whether snow should be shown.
 */
function chrisn_should_show_snow() {
    $settings = chrisn_get_settings();

    if ( ! empty( $settings['shortcode_only'] ) ) {
        global $post;

        if (
            isset( $post->post_content ) &&
            (
                has_shortcode( $post->post_content, 'christmas_snowflakes' ) ||
                has_shortcode( $post->post_content, 'christmas_snow' )
            )
        ) {
            return true;
        }

        return false;
    }

    if ( ! empty( $settings['home_only'] ) && ! is_front_page() ) {
        return false;
    }

    if ( ! empty( $settings['december_only'] ) ) {
        $timestamp = current_time( 'timestamp' );
        $month     = (int) gmdate( 'n', $timestamp );
        $day       = (int) gmdate( 'j', $timestamp );

        if ( ! ( 12 === $month && $day >= 1 && $day <= 31 ) ) {
            return false;
        }
    }

    return true;
}

/**
 * Enqueue frontend scripts and styles.
 */
function chrisn_enqueue_scripts() {
    $settings = chrisn_get_settings();

    if ( empty( $settings['shortcode_only'] ) && (int) $settings['flakes_per_second'] <= 0 ) {
        return;
    }

    if ( ! chrisn_should_show_snow() ) {
        return;
    }

    wp_enqueue_style(
        'chrisn-snow-style',
        plugin_dir_url( __FILE__ ) . 'snow.css',
        array(),
        '1.2'
    );

    wp_enqueue_script(
        'chrisn-snow',
        plugin_dir_url( __FILE__ ) . 'snow.js',
        array(),
        '1.2',
        true
    );

    wp_localize_script(
        'chrisn-snow',
        'chrisnSettings',
        array(
            'flakesPerSecond' => (int) $settings['flakes_per_second'],
            'speedMin'        => (int) $settings['speed_min'],
            'speedMax'        => (int) $settings['speed_max'],
            'color'           => $settings['color'],
            'shortcodeOnly'   => ! empty( $settings['shortcode_only'] ) ? 1 : 0,
            'decemberOnly'    => ! empty( $settings['december_only'] ) ? 1 : 0,
        )
    );
}
add_action( 'wp_enqueue_scripts', 'chrisn_enqueue_scripts' );

/**
 * Admin menu.
 */
function chrisn_add_admin_menu() {
    add_options_page(
        __( 'Christmas Snowflakes', 'christmas-snowflakes' ),
        __( 'Christmas Snowflakes', 'christmas-snowflakes' ),
        'manage_options',
        'chrisn-settings',
        'chrisn_render_settings_page'
    );
}
add_action( 'admin_menu', 'chrisn_add_admin_menu' );

/**
 * Register settings.
 */
function chrisn_register_settings() {
    register_setting(
        'chrisn_settings_group',
        CHRISN_OPTION_KEY,
        'chrisn_sanitize_settings'
    );
}
add_action( 'admin_init', 'chrisn_register_settings' );

/**
 * Sanitize settings.
 */
function chrisn_sanitize_settings( $input ) {
    $output = array();

    $output['flakes_per_second'] = max( 0, min( 50, intval( $input['flakes_per_second'] ?? 5 ) ) );
    $output['speed_min']         = max( 1, min( 30, intval( $input['speed_min'] ?? 5 ) ) );
    $output['speed_max']         = max( $output['speed_min'], min( 60, intval( $input['speed_max'] ?? 10 ) ) );

    $color = trim( $input['color'] ?? '#ffffff' );
    if ( ! preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $color ) ) {
        $color = '#ffffff';
    }
    $output['color'] = $color;

    $output['home_only']      = ! empty( $input['home_only'] ) ? 1 : 0;
    $output['december_only']  = ! empty( $input['december_only'] ) ? 1 : 0;
    $output['shortcode_only'] = ! empty( $input['shortcode_only'] ) ? 1 : 0;

    return $output;
}

/**
 * Render settings page.
 */
function chrisn_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $settings = chrisn_get_settings();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Christmas Snowflakes', 'christmas-snowflakes' ); ?></h1>

        <form method="post" action="options.php">
            <?php settings_fields( 'chrisn_settings_group' ); ?>

            <table class="form-table" role="presentation">

                <tr>
                    <th scope="row">
                        <label for="chrisn_flakes_per_second"><?php esc_html_e( 'Flakes per second', 'christmas-snowflakes' ); ?></label>
                    </th>
                    <td>
                        <input type="number" id="chrisn_flakes_per_second"
                               name="<?php echo esc_attr( CHRISN_OPTION_KEY ); ?>[flakes_per_second]"
                               value="<?php echo esc_attr( $settings['flakes_per_second'] ); ?>"
                               min="0" max="50" />
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="chrisn_speed_min"><?php esc_html_e( 'Speed (min seconds)', 'christmas-snowflakes' ); ?></label>
                    </th>
                    <td>
                        <input type="number" id="chrisn_speed_min"
                               name="<?php echo esc_attr( CHRISN_OPTION_KEY ); ?>[speed_min]"
                               value="<?php echo esc_attr( $settings['speed_min'] ); ?>"
                               min="1" max="30" />
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="chrisn_speed_max"><?php esc_html_e( 'Speed (max seconds)', 'christmas-snowflakes' ); ?></label>
                    </th>
                    <td>
                        <input type="number" id="chrisn_speed_max"
                               name="<?php echo esc_attr( CHRISN_OPTION_KEY ); ?>[speed_max]"
                               value="<?php echo esc_attr( $settings['speed_max'] ); ?>"
                               min="1" max="60" />
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="chrisn_color"><?php esc_html_e( 'Snowflake color', 'christmas-snowflakes' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="chrisn_color"
                               name="<?php echo esc_attr( CHRISN_OPTION_KEY ); ?>[color]"
                               value="<?php echo esc_attr( $settings['color'] ); ?>"
                               class="regular-text" />
                    </td>
                </tr>

                <tr>
                    <th scope="row"><?php esc_html_e( 'Display options', 'christmas-snowflakes' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox"
                                   name="<?php echo esc_attr( CHRISN_OPTION_KEY ); ?>[home_only]"
                                   value="1" <?php checked( $settings['home_only'], 1 ); ?> />
                            <?php esc_html_e( 'Show snowflakes only on the homepage', 'christmas-snowflakes' ); ?>
                        </label><br />

                        <label>
                            <input type="checkbox"
                                   name="<?php echo esc_attr( CHRISN_OPTION_KEY ); ?>[december_only]"
                                   value="1" <?php checked( $settings['december_only'], 1 ); ?> />
                            <?php esc_html_e( 'Enable automatically only during December', 'christmas-snowflakes' ); ?>
                        </label><br />

                        <label>
                            <input type="checkbox"
                                   name="<?php echo esc_attr( CHRISN_OPTION_KEY ); ?>[shortcode_only]"
                                   value="1" <?php checked( $settings['shortcode_only'], 1 ); ?> />
                            <?php
echo wp_kses_post(
    sprintf(
        /* translators: %s: shortcode example */
        __( 'Use %s shortcode only', 'christmas-snowflakes' ),
        '<code>[christmas_snowflakes]</code>'
    )
);
?>

                        </label>
                    </td>
                </tr>

            </table>

            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

/**
 * Shortcode handler.
 */
function chrisn_shortcode_handler( $atts = array() ) {
    $atts = shortcode_atts(
        array(
            'flakes'    => '',
            'color'     => '',
            'speed_min' => '',
            'speed_max' => '',
            'svg_set'   => '',
        ),
        $atts,
        'christmas_snowflakes'
    );

    $json = wp_json_encode( $atts ) ?: '{}';

    return sprintf(
        '<div class="chrisn-shortcode-marker" data-chrisn-atts="%s" aria-hidden="true" style="display:none;"></div>',
        esc_attr( $json )
    );
}

add_shortcode( 'christmas_snowflakes', 'chrisn_shortcode_handler' ); // primary
add_shortcode( 'christmas_snow', 'chrisn_shortcode_handler' );      // backward compatibility

/**
 * Admin notice asking for review (polite & allowed)
 */
add_action( 'admin_notices', 'christmas_snowflakes_review_notice' );

function christmas_snowflakes_review_notice() {
    // Only show to admins
    if ( ! current_user_can( 'install_plugins' ) ) {
        return;
    }

    // Optional: show only on Plugins page
    $screen = get_current_screen();
    if ( isset( $screen->id ) && $screen->id !== 'plugins' ) {
        return;
    }

    echo '<div class="notice notice-info is-dismissible">
        <p>
            If you enjoy <strong>Christmas Snowflakes</strong>, please consider leaving a review on WordPress.org ⭐⭐⭐⭐⭐
        </p>
    </div>';
}
