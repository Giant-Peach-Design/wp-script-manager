<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GP_Script_Manager_Renderer {

	/** @var array|null Render plan for the current request, built lazily. */
	private static $plan = null;

	public static function register() {
		add_action( 'wp_head', array( __CLASS__, 'render_head' ), 99 );
		add_action( 'wp_body_open', array( __CLASS__, 'render_body_open' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'render_footer' ), 99 );
	}

	public static function render_head() {
		self::render_position( 'wp_head' );
	}

	public static function render_body_open() {
		self::render_position( 'wp_body_open' );
	}

	public static function render_footer() {
		self::render_position( 'wp_footer' );
		self::maybe_print_loader();
	}

	private static function render_position( $position ) {
		if ( is_admin() ) {
			return;
		}

		$plan = self::plan();
		if ( empty( $plan[ $position ] ) ) {
			return;
		}

		foreach ( $plan[ $position ] as $script ) {
			echo "\n<!-- gp-script-manager: " . esc_html( $script['name'] ) . " -->\n";
			echo self::build_tag( $script ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — script markup is intentionally raw.
			echo "\n";
		}
	}

	private static function plan() {
		if ( self::$plan === null ) {
			self::$plan = GP_Script_Manager_Render_Plan::build(
				GP_Script_Manager_Repository::enabled_scripts(),
				self::current_context()
			);
		}
		return self::$plan;
	}

	private static function current_context() {
		return array(
			'logged_in'          => is_user_logged_in(),
			'queried_id'         => (int) get_queried_object_id(),
			'is_front_page'      => is_front_page(),
			'is_single'          => is_single(),
			'is_page'            => is_page(),
			'is_archive_or_home' => is_archive() || is_home(),
			'is_search'          => is_search(),
			'is_404'             => is_404(),
		);
	}

	private static function build_tag( $script ) {
		$strategy = $script['strategy'];

		if ( $strategy === 'on-interaction' ) {
			return self::build_deferred_tag( $script );
		}

		switch ( $script['type'] ) {
			case 'external':
				return self::external_tag( $script['src'], $strategy );
			case 'inline':
				return '<script>' . $script['content'] . '</script>';
			case 'html':
				return $script['content'];
		}
		return '';
	}

	private static function external_tag( $src, $strategy ) {
		$attrs = ' src="' . esc_url( $src ) . '"';
		if ( $strategy === 'defer' ) {
			$attrs .= ' defer';
		} elseif ( $strategy === 'async' ) {
			$attrs .= ' async';
		}
		return '<script' . $attrs . '></script>';
	}

	/**
	 * Encode a script as a payload that the on-interaction loader will activate
	 * after the first user gesture (pointerdown/keydown/scroll/touchstart).
	 */
	private static function build_deferred_tag( $script ) {
		$payload = array(
			'type'    => $script['type'],
			'src'     => $script['src'] ?? '',
			'content' => $script['content'] ?? '',
		);
		// Use a non-executing script type so the browser doesn't run it until the loader rewrites it.
		return '<script type="text/plain" data-gp-script="1">' . wp_json_encode( $payload ) . '</script>';
	}

	private static function maybe_print_loader() {
		if ( is_admin() ) {
			return;
		}

		$plan = self::plan();
		if ( empty( $plan['needs_loader'] ) ) {
			return;
		}

		echo "\n<script>";
		echo self::loader_js(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo "</script>\n";
	}

	private static function loader_js() {
		// Minified inline loader. Activates all <script type="text/plain" data-gp-script>
		// tags on first user interaction. Falls back to a 5s timeout so bots and
		// no-interaction sessions still load (configurable via filter).
		$timeout = (int) apply_filters( 'gp_script_manager_interaction_timeout_ms', 5000 );

		return <<<JS
(function(){
	var loaded=false;
	function load(){
		if(loaded)return;loaded=true;
		var tags=document.querySelectorAll('script[type="text/plain"][data-gp-script]');
		tags.forEach(function(tag){
			try{
				var data=JSON.parse(tag.textContent);
				var s=document.createElement('script');
				if(data.type==='external'&&data.src){s.src=data.src;}
				else if(data.type==='html'){var d=document.createElement('div');d.innerHTML=data.content;tag.parentNode.insertBefore(d,tag);return;}
				else{s.text=data.content||'';}
				tag.parentNode.insertBefore(s,tag);
			}catch(e){}
		});
		events.forEach(function(ev){window.removeEventListener(ev,load,{passive:true});});
	}
	var events=['pointerdown','keydown','scroll','touchstart','mousemove'];
	events.forEach(function(ev){window.addEventListener(ev,load,{passive:true,once:true});});
	setTimeout(load,{$timeout});
})();
JS;
	}
}
