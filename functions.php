<?php
/**
 * Sortly Waste Guide setup, admin settings, and image-classification API.
 *
 * @package Sortly_Waste_Guide
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sortly_waste_guide_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'sortly_waste_guide_setup' );

function sortly_waste_guide_assets() {
	$theme_version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'sortly-google-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'sortly-waste-guide', get_stylesheet_uri(), array( 'sortly-google-fonts' ), $theme_version );
	wp_enqueue_script( 'sortly-waste-guide', get_template_directory_uri() . '/app.js', array(), $theme_version, true );
	wp_add_inline_script(
		'sortly-waste-guide',
		'window.SortlyConfig = ' . wp_json_encode(
			array(
				'classifyUrl' => esc_url_raw( rest_url( 'sortly/v1/classify' ) ),
				'aiEnabled'  => (bool) get_option( 'sortly_ai_api_key' ),
			)
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'sortly_waste_guide_assets' );

function sortly_waste_guide_settings_page() {
	add_options_page( 'Sortly AI Settings', 'Sortly AI', 'manage_options', 'sortly-ai-settings', 'sortly_waste_guide_render_settings' );
}
add_action( 'admin_menu', 'sortly_waste_guide_settings_page' );

function sortly_waste_guide_register_settings() {
	register_setting( 'sortly_ai_settings', 'sortly_ai_api_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );
	register_setting( 'sortly_ai_settings', 'sortly_ai_endpoint', array( 'sanitize_callback' => 'esc_url_raw' ) );
	register_setting( 'sortly_ai_settings', 'sortly_ai_model', array( 'sanitize_callback' => 'sanitize_text_field' ) );
}
add_action( 'admin_init', 'sortly_waste_guide_register_settings' );

function sortly_waste_guide_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1>Sortly AI classification</h1>
		<p>Connect an OpenAI-compatible vision API. The secret key stays in WordPress and is never sent to visitors' browsers.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'sortly_ai_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="sortly_ai_endpoint">API endpoint</label></th><td><input class="regular-text" type="url" id="sortly_ai_endpoint" name="sortly_ai_endpoint" value="<?php echo esc_attr( get_option( 'sortly_ai_endpoint', 'https://api.openai.com/v1/chat/completions' ) ); ?>"><p class="description">Must be an HTTPS chat-completions endpoint that accepts image input.</p></td></tr>
				<tr><th scope="row"><label for="sortly_ai_model">Vision model</label></th><td><input class="regular-text" type="text" id="sortly_ai_model" name="sortly_ai_model" value="<?php echo esc_attr( get_option( 'sortly_ai_model', 'gpt-4o-mini' ) ); ?>"></td></tr>
				<tr><th scope="row"><label for="sortly_ai_api_key">API key</label></th><td><input class="regular-text" autocomplete="new-password" type="password" id="sortly_ai_api_key" name="sortly_ai_api_key" value="<?php echo esc_attr( get_option( 'sortly_ai_api_key', '' ) ); ?>"><p class="description">Keep this secret. API usage may incur charges from your provider.</p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function sortly_waste_guide_register_api() {
	register_rest_route(
		'sortly/v1',
		'/classify',
		array(
			'methods'             => 'POST',
			'callback'            => 'sortly_waste_guide_classify',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'sortly_waste_guide_register_api' );

function sortly_waste_guide_classify( WP_REST_Request $request ) {
	$api_key = trim( (string) get_option( 'sortly_ai_api_key', '' ) );
	if ( '' === $api_key ) {
		return new WP_Error( 'sortly_ai_not_configured', 'AI classification is not configured yet. Please choose an item category manually or contact the site administrator.', array( 'status' => 503 ) );
	}
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$rate_key = 'sortly_rate_' . md5( $ip );
	$requests = (int) get_transient( $rate_key );
	if ( $requests >= 12 ) {
		return new WP_Error( 'sortly_rate_limit', 'Please wait a minute before trying another image.', array( 'status' => 429 ) );
	}
	set_transient( $rate_key, $requests + 1, MINUTE_IN_SECONDS );

	$files = $request->get_file_params();
	$file  = isset( $files['image'] ) ? $files['image'] : null;
	if ( ! is_array( $file ) || UPLOAD_ERR_OK !== $file['error'] || empty( $file['tmp_name'] ) ) {
		return new WP_Error( 'sortly_invalid_upload', 'Please upload a valid image.', array( 'status' => 400 ) );
	}
	if ( (int) $file['size'] > 5 * MB_IN_BYTES ) {
		return new WP_Error( 'sortly_image_too_large', 'Please choose an image smaller than 5 MB.', array( 'status' => 413 ) );
	}
	$mime = wp_check_filetype_and_ext( $file['tmp_name'], sanitize_file_name( $file['name'] ) );
	$allowed_types = array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' );
	if ( empty( $mime['type'] ) || ! in_array( $mime['type'], $allowed_types, true ) ) {
		return new WP_Error( 'sortly_invalid_image_type', 'Use a JPG, PNG, WEBP, or GIF image.', array( 'status' => 400 ) );
	}
	$image_data = file_get_contents( $file['tmp_name'] );
	if ( false === $image_data ) {
		return new WP_Error( 'sortly_image_read_error', 'Could not read that image. Please try another one.', array( 'status' => 400 ) );
	}

	$endpoint = get_option( 'sortly_ai_endpoint', 'https://api.openai.com/v1/chat/completions' );
	if ( 0 !== strpos( $endpoint, 'https://' ) ) {
		return new WP_Error( 'sortly_endpoint_https', 'The AI endpoint must use HTTPS.', array( 'status' => 500 ) );
	}
	$prompt = 'Classify the main visible waste item. Return ONLY JSON with keys type, item, confidence, reason. type must be one of plastic, paper, glass, can, food, battery, general. item is a short item name, confidence is an integer from 0 to 100, reason is one short sentence. If uncertain or multiple items, use general and low confidence. Do not infer disposal rules from an image.';
	$payload = array(
		'model'           => get_option( 'sortly_ai_model', 'gpt-4o-mini' ),
		'temperature'     => 0.1,
		'response_format' => array( 'type' => 'json_object' ),
		'messages'        => array(
			array(
				'role'    => 'user',
				'content' => array(
					array( 'type' => 'text', 'text' => $prompt ),
					array( 'type' => 'image_url', 'image_url' => array( 'url' => 'data:' . $mime['type'] . ';base64,' . base64_encode( $image_data ), 'detail' => 'low' ) ),
				),
			),
			),
	);
	$response = wp_remote_post(
		$endpoint,
		array(
			'timeout'     => 45,
			'headers'     => array( 'Authorization' => 'Bearer ' . $api_key, 'Content-Type' => 'application/json' ),
			'body'        => wp_json_encode( $payload ),
			'data_format' => 'body',
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'sortly_ai_unreachable', 'Could not reach the AI service. Please try again shortly.', array( 'status' => 502 ) );
	}
	$status = wp_remote_retrieve_response_code( $response );
	$body   = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( $status < 200 || $status >= 300 || empty( $body['choices'][0]['message']['content'] ) ) {
		return new WP_Error( 'sortly_ai_error', 'The AI service could not classify this image. Check the site AI settings and try again.', array( 'status' => 502 ) );
	}
	$result = json_decode( $body['choices'][0]['message']['content'], true );
	$types  = array( 'plastic', 'paper', 'glass', 'can', 'food', 'battery', 'general' );
	if ( ! is_array( $result ) || empty( $result['type'] ) || ! in_array( $result['type'], $types, true ) ) {
		return new WP_Error( 'sortly_ai_bad_response', 'The AI returned an unusable result. Please try again.', array( 'status' => 502 ) );
	}
	return rest_ensure_response(
		array(
			'type'       => $result['type'],
			'item'       => sanitize_text_field( isset( $result['item'] ) ? $result['item'] : '' ),
			'confidence' => max( 0, min( 100, absint( isset( $result['confidence'] ) ? $result['confidence'] : 0 ) ) ),
			'reason'     => sanitize_text_field( isset( $result['reason'] ) ? $result['reason'] : '' ),
		)
	);
}
