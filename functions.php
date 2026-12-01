<?php
/**
 * Sortly Waste Guide theme setup and assets.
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
}
add_action( 'wp_enqueue_scripts', 'sortly_waste_guide_assets' );
