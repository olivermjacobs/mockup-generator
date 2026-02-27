<?php

if (! defined('ABSPATH')) {
	exit;
}

class AIBMG_REST {
	/**
	 * Register REST routes.
	 */
	public static function register_routes() {
		register_rest_route(
			'ai-badge/v1',
			'/generate',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array(__CLASS__, 'generate_badge'),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handle generation request.
	 */
	public static function generate_badge(WP_REST_Request $request) {
		$nonce = $request->get_header('X-WP-Nonce');
		if (! $nonce || ! wp_verify_nonce($nonce, 'wp_rest')) {
			return new WP_Error('aibmg_invalid_nonce', 'Invalid nonce.', array('status' => 403));
		}

		if (empty($_FILES['logo'])) {
			return new WP_Error('aibmg_missing_logo', 'Logo file is required.', array('status' => 400));
		}

		$file_name = isset($_FILES['logo']['name']) ? sanitize_file_name(wp_unslash($_FILES['logo']['name'])) : '';
		$file_type = wp_check_filetype($file_name);
		$allowed   = array('image/png', 'image/jpeg', 'image/svg+xml');
		if (empty($file_type['type']) || ! in_array($file_type['type'], $allowed, true)) {
			return new WP_Error('aibmg_invalid_logo_type', 'Logo must be a PNG, JPG, or SVG.', array('status' => 400));
		}

		if (! defined('BADGE_OPENAI_KEY') || empty(BADGE_OPENAI_KEY)) {
			return new WP_Error('aibmg_missing_api_key', 'BADGE_OPENAI_KEY is not defined.', array('status' => 500));
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_upload('logo', 0);
		if (is_wp_error($attachment_id)) {
			return new WP_Error('aibmg_upload_failed', $attachment_id->get_error_message(), array('status' => 500));
		}

		$logo_url = wp_get_attachment_url($attachment_id);
		if (! $logo_url) {
			return new WP_Error('aibmg_logo_url_missing', 'Uploaded logo URL could not be resolved.', array('status' => 500));
		}

		$image_b64 = self::request_responses_image($logo_url);
		if (is_wp_error($image_b64)) {
			return $image_b64;
		}

		$generated_url = self::save_generated_image($image_b64);
		if (is_wp_error($generated_url)) {
			return $generated_url;
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'image'   => esc_url_raw($generated_url),
			)
		);
	}

	/**
	 * Call OpenAI Responses API and return image base64.
	 *
	 * @return string|WP_Error
	 */
	private static function request_responses_image($logo_url) {
		$payload = array(
			'model' => 'gpt-4.1',
			'input' => array(
				array(
					'role' => 'user',
					'content' => array(
						array(
							'type' => 'input_text',
							'text' => 'Create a photorealistic enamel pin badge mockup using the uploaded logo EXACTLY as provided. Do not change casing, text, font, or proportions. Render as premium enamel pin with polished metal edge, glossy enamel, clean white studio background, soft drop shadow.',
						),
						array(
							'type'      => 'input_image',
							'image_url' => esc_url_raw($logo_url),
						),
					),
				),
			),
			'tools' => array(
				array(
					'type' => 'image_generation',
				),
			),
		);

		$response = wp_remote_post(
			'https://api.openai.com/v1/responses',
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . BADGE_OPENAI_KEY,
					'Content-Type'  => 'application/json',
				),
				'timeout' => 120,
				'body'    => wp_json_encode($payload),
			)
		);

		if (is_wp_error($response)) {
			return new WP_Error('aibmg_openai_request_failed', $response->get_error_message(), array('status' => 500));
		}

		$status = (int) wp_remote_retrieve_response_code($response);
		$body   = wp_remote_retrieve_body($response);
		$data   = json_decode($body, true);
		if ($status < 200 || $status >= 300) {
			$message = isset($data['error']['message']) ? sanitize_text_field($data['error']['message']) : 'OpenAI Responses API returned an error.';
			return new WP_Error('aibmg_openai_error', $message, array('status' => 500));
		}

		$b64 = '';
		if (isset($data['output']) && is_array($data['output'])) {
			foreach ($data['output'] as $item) {
				if (isset($item['content']) && is_array($item['content'])) {
					foreach ($item['content'] as $content_item) {
						if (isset($content_item['image']['b64_json']) && is_string($content_item['image']['b64_json'])) {
							$b64 = $content_item['image']['b64_json'];
							break 2;
						}
					}
				}

				if (isset($item['type']) && 'image_generation_call' === $item['type'] && isset($item['result']) && is_string($item['result'])) {
					$b64 = $item['result'];
					break;
				}
			}
		}
		if ('' === $b64) {
			return new WP_Error('aibmg_openai_invalid_response', 'No image data returned by Responses API.', array('status' => 500));
		}

		return $b64;
	}

	/**
	 * Decode, save, and attach generated image to Media Library.
	 *
	 * @return string|WP_Error
	 */
	private static function save_generated_image($b64) {
		$binary = base64_decode($b64, true);
		if (false === $binary) {
			return new WP_Error('aibmg_decode_failed', 'Could not decode generated image.', array('status' => 500));
		}

		$filename = 'badge-generated-' . time() . '.png';
		$upload   = wp_upload_bits($filename, null, $binary);
		if (! empty($upload['error'])) {
			return new WP_Error('aibmg_image_save_failed', sanitize_text_field($upload['error']), array('status' => 500));
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';

		$wp_filetype = wp_check_filetype(basename($upload['file']), null);
		$attachment  = array(
			'post_mime_type' => $wp_filetype['type'],
			'post_title'     => sanitize_file_name(pathinfo($filename, PATHINFO_FILENAME)),
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		$attach_id = wp_insert_attachment($attachment, $upload['file']);
		if (is_wp_error($attach_id) || ! $attach_id) {
			return new WP_Error('aibmg_attachment_failed', 'Could not insert generated image into Media Library.', array('status' => 500));
		}

		$attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
		wp_update_attachment_metadata($attach_id, $attach_data);

		$url = wp_get_attachment_url($attach_id);
		if (! $url) {
			return new WP_Error('aibmg_generated_url_missing', 'Could not resolve generated image URL.', array('status' => 500));
		}

		return esc_url_raw($url);
	}
}
