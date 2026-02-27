<?php

/**
 * Plugin Name: AI Badge Mockup Generator
 * Description: Upload a logo and generate badge mockup previews.
 * Version: 2.17
 * Author: Sprint 1
 * Text Domain: ai-badge-mockup-generator
 */

if (! defined('ABSPATH')) {
	exit;
}

define('AIBMG_VERSION', '2.17');
define('AIBMG_PLUGIN_FILE', __FILE__);
define('AIBMG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AIBMG_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once AIBMG_PLUGIN_DIR . 'includes/class-database.php';
require_once AIBMG_PLUGIN_DIR . 'includes/class-rest.php';

register_activation_hook(AIBMG_PLUGIN_FILE, array('AIBMG_Database', 'activate'));
add_action('rest_api_init', array('AIBMG_REST', 'register_routes'));

/**
 * Enqueue front-end assets.
 *
 * @return void
 */
function aibmg_enqueue_assets() {
	wp_enqueue_style(
		'aibmg-styles',
		AIBMG_PLUGIN_URL . 'assets/styles.css',
		array(),
		AIBMG_VERSION
	);

	wp_enqueue_script(
		'aibmg-script',
		AIBMG_PLUGIN_URL . 'assets/script.js',
		array(),
		AIBMG_VERSION,
		true
	);

	wp_localize_script(
		'aibmg-script',
		'aibmgData',
		array(
			'restUrl' => esc_url_raw(rest_url('ai-badge/v1/generate')),
			'nonce'   => wp_create_nonce('wp_rest'),
		)
	);
}

/**
 * Render shortcode UI.
 *
 * @return string
 */
function aibmg_render_shortcode() {
	aibmg_enqueue_assets();

	wp_enqueue_script(
		'aibmg-tailwind-cdn',
		'https://cdn.tailwindcss.com',
		array(),
		null,
		false
	);

	ob_start();
	?>
	<section class="aibmg-wrap py-10 px-4 sm:px-6">
		<div class="aibmg-card max-w-4xl mx-auto bg-white rounded-2xl shadow-xl p-6 sm:p-10">
			<h2 class="text-2xl sm:text-4xl font-bold text-slate-900 text-center mb-8">
				<?php echo esc_html__('Upload your logo and see your badge design', 'ai-badge-mockup-generator'); ?>
			</h2>

			<form id="aibmg-form" class="space-y-8">
				<div>
					<label for="aibmg-logo" class="block text-sm font-semibold text-slate-700 mb-2">
						<?php echo esc_html__('Logo upload', 'ai-badge-mockup-generator'); ?>
					</label>
					<input
						id="aibmg-logo"
						name="logo"
						type="file"
						accept=".png,.jpg,.jpeg,.svg,image/png,image/jpeg,image/svg+xml"
						class="block w-full text-sm text-slate-700 border border-slate-300 rounded-lg p-3 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 transition"
						required
					/>
					<p class="mt-2 text-xs text-slate-500">
						<?php echo esc_html__('Allowed types: PNG, JPG, SVG', 'ai-badge-mockup-generator'); ?>
					</p>
				</div>

				<button
					type="submit"
					class="w-full bg-slate-900 text-white font-semibold py-3 px-6 rounded-lg hover:bg-slate-700 transition shadow-md"
				>
					<?php echo esc_html__('Generate Badge', 'ai-badge-mockup-generator'); ?>
				</button>
			</form>
			<p class="mt-3 text-center text-xs text-slate-500">
				<?php echo esc_html(sprintf(__('Version %s', 'ai-badge-mockup-generator'), AIBMG_VERSION)); ?>
			</p>

			<div id="aibmg-loader" class="hidden mt-8">
				<div class="aibmg-loader-panel">
					<div class="aibmg-spinner" aria-hidden="true"></div>
					<p id="aibmg-loader-text" class="text-lg font-medium text-slate-700 mt-5">Stamping metal...</p>
				</div>
			</div>

			<div id="aibmg-results" class="hidden mt-10 opacity-0">
				<div class="aibmg-image-panel">
					<img id="aibmg-image" src="" alt="<?php echo esc_attr__('Badge mockup', 'ai-badge-mockup-generator'); ?>" class="aibmg-image" />
				</div>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

add_shortcode('ai_badge_mockup', 'aibmg_render_shortcode');
