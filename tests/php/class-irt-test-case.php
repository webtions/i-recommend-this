<?php
/**
 * Shared helpers for the I Recommend This tests.
 *
 * @package IRecommendThis
 */

/**
 * Thrown from a hook to stop the AJAX callback before its final exit().
 */
class IRT_Test_Halt extends Exception {

	/**
	 * HTML the AJAX callback was about to print.
	 *
	 * @var string
	 */
	public $html = '';
}

/**
 * Base class: runs the real AJAX endpoint without letting exit() kill PHPUnit.
 */
abstract class IRT_Test_Case extends WP_Ajax_UnitTestCase {

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();

		// Every real request is a fresh PHP process. The processor caches the count
		// per post in a static variable, which would go stale across the several
		// requests a test makes, so always read the count from the database.
		add_filter(
			'irecommendthis_pre_process_count',
			static function ( $count, $post_id ) {
				clean_post_cache( $post_id );
				return (int) get_post_meta( $post_id, '_recommended', true );
			},
			10,
			2
		);

		$_COOKIE                = array();
		$_POST                  = array();
		$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
		$this->set_plugin_options( array() );
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		$_COOKIE = array();
		$_POST   = array();
		parent::tear_down();
	}

	/**
	 * Replace plugin settings (defaults are filled in).
	 *
	 * Note the processor caches settings per post, so set options before the
	 * first request for a post.
	 *
	 * @param array $overrides Settings to override.
	 */
	protected function set_plugin_options( array $overrides ) {
		update_option(
			'irecommendthis_settings',
			array_merge(
				array(
					'add_to_posts'      => '0',
					'add_to_other'      => '0',
					'text_zero_suffix'  => 'Like this',
					'text_one_suffix'   => 'Like',
					'text_more_suffix'  => 'Likes',
					'link_title_new'    => 'Like this',
					'link_title_active' => 'Unlike this',
					'disable_css'       => '0',
					'hide_zero'         => '0',
					'enable_unique_ip'  => '0',
					'recommend_style'   => '1',
				),
				$overrides
			)
		);
	}

	/**
	 * Create a published post with a given recommend count.
	 *
	 * @param int    $count Starting count.
	 * @param string $title Post title.
	 * @return int Post ID.
	 */
	protected function make_post( $count = 0, $title = '' ) {
		$args = array( 'post_status' => 'publish' );
		if ( '' !== $title ) {
			$args['post_title'] = $title;
		}
		$post_id = self::factory()->post->create( $args );
		update_post_meta( $post_id, '_recommended', $count );
		return $post_id;
	}

	/**
	 * Current count stored for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return int Count.
	 */
	protected function count_for( $post_id ) {
		clean_post_cache( $post_id );
		return (int) get_post_meta( $post_id, '_recommended', true );
	}

	/**
	 * Number of rows in the votes table for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return int Row count.
	 */
	protected function vote_rows( $post_id ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}irecommendthis_votes WHERE post_id = %d", $post_id ) // phpcs:ignore
		);
	}

	/**
	 * Call the real wp_ajax_irecommendthis callback.
	 *
	 * @param array $post POST fields.
	 * @return array {
	 *     @type string     $kind 'html' for a normal reply, 'json' for a wp_send_json_* reply.
	 *     @type string|array $body HTML string or decoded JSON.
	 * }
	 */
	protected function ajax( array $post ) {
		$_POST    = $post;
		$_REQUEST = $post;

		// The callback ends with echo + exit(). Stop just before that, and keep the HTML.
		$halt = static function ( $output ) {
			$e       = new IRT_Test_Halt();
			$e->html = $output;
			throw $e;
		};
		add_filter( 'irecommendthis_count_output', $halt, 9999 );

		$this->_last_response = '';
		$level                = ob_get_level();
		ob_start();
		try {
			do_action( 'wp_ajax_irecommendthis' );
			$result = array(
				'kind' => 'html',
				'body' => ob_get_clean(),
			);
		} catch ( WPAjaxDieContinueException $e ) {
			// wp_send_json_* ended the request; the test case's die handler stored the output.
			$result = array(
				'kind' => 'json',
				'body' => json_decode( $this->_last_response, true ),
			);
		} catch ( IRT_Test_Halt $e ) {
			$result = array(
				'kind' => 'html',
				'body' => $e->html,
			);
		}
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}
		remove_filter( 'irecommendthis_count_output', $halt, 9999 );

		return $result;
	}

	/**
	 * Send a like (or unlike) through the AJAX endpoint with a valid nonce.
	 *
	 * @param int  $post_id    Post ID.
	 * @param bool $unrecommend Unlike instead of like.
	 * @return array Result from ajax().
	 */
	protected function ajax_vote( $post_id, $unrecommend = false ) {
		return $this->ajax(
			array(
				'action'       => 'irecommendthis',
				'recommend_id' => (string) $post_id,
				'unrecommend'  => $unrecommend ? 'true' : 'false',
				'nonce'        => wp_create_nonce( 'irecommendthis-nonce' ),
			)
		);
	}

	/**
	 * Pretend the visitor holds the "I liked this" cookie.
	 *
	 * @param int $post_id Post ID.
	 */
	protected function give_cookie( $post_id ) {
		$_COOKIE[ 'irecommendthis_' . $post_id ] = (string) time();
	}
}
