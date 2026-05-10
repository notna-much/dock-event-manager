<?php
/**
 * Dock Event Manager - Fireworks Event (Shortcode Version)
 */

if (!defined('ABSPATH')) {
    exit;
}

class DEM_Fireworks {

    public function __construct() {
        add_shortcode('dock_fireworks', [$this, 'render_fireworks']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
    }

    public function enqueue_scripts() {

        // Load Toontown-style JS
        wp_enqueue_script(
            'dem-fireworks',
            plugin_dir_url(__FILE__) . 'js/fireworks.js',
            [],
            time(),
            true
        );

        // Load Toontown-style CSS
        wp_enqueue_style(
            'dem-fireworks-style',
            plugin_dir_url(__FILE__) . 'js/fireworks.css',
            [],
            time()
        );
    }

    public function render_fireworks() {

        ob_start();
        ?>

        <div id="dock-fireworks-container"></div>

        <?php
        return ob_get_clean();
    }
}