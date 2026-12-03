<?php
/**
 * Tests for the like / unlike AJAX endpoint.
 *
 * @package IRecommendThis
 */

/**
 * AJAX endpoint tests.
 */
class Test_IRT_Ajax extends IRT_Test_Case {

	/**
	 * Votes table exists after activation.
	 */
	public function test_votes_table_exists() {
		global $themeist_i_recommend_this;
		$this->assertTrue( $themeist_i_recommend_this->get_db_upgrader()->table_exists() );
	}

	/**
	 * Like increments the meta, returns count HTML and adds one vote row with IP tracking on.
	 */
	public function test_like_increments_meta_and_adds_vote_row() {
		$this->set_plugin_options( array( 'enable_unique_ip' => '1' ) );
		$post_id = $this->make_post( 0 );

		$result = $this->ajax_vote( $post_id );

		$this->assertSame( 'html', $result['kind'] );
		$this->assertSame(
			'<span class="irecommendthis-count">1</span> <span class="irecommendthis-suffix">Like</span>',
			$result['body']
		);
		$this->assertSame( 1, $this->count_for( $post_id ) );
		$this->assertSame( 1, $this->vote_rows( $post_id ) );
	}

	/**
	 * Same visitor (cookie present) liking again does not increment.
	 */
	public function test_second_like_with_cookie_does_not_increment() {
		$this->set_plugin_options( array( 'enable_unique_ip' => '1' ) );
		$post_id = $this->make_post( 0 );

		$this->ajax_vote( $post_id );
		$this->give_cookie( $post_id );
		$this->ajax_vote( $post_id );

		$this->assertSame( 1, $this->count_for( $post_id ) );
		$this->assertSame( 1, $this->vote_rows( $post_id ) );
	}

	/**
	 * With IP tracking off, the cookie alone blocks duplicates and no vote row is written.
	 */
	public function test_cookie_blocks_duplicates_when_ip_tracking_off() {
		$this->set_plugin_options( array( 'enable_unique_ip' => '0' ) );
		$post_id = $this->make_post( 4 );

		$this->ajax_vote( $post_id );
		$this->assertSame( 5, $this->count_for( $post_id ) );

		$this->give_cookie( $post_id );
		$this->ajax_vote( $post_id );
		$this->ajax_vote( $post_id );

		$this->assertSame( 5, $this->count_for( $post_id ) );
		$this->assertSame( 0, $this->vote_rows( $post_id ) );
	}

	/**
	 * Same IP hash, cookie cleared, IP tracking on: a repeat like must not count twice.
	 */
	public function test_second_like_from_same_ip_without_cookie_does_not_increment() {
		$this->set_plugin_options( array( 'enable_unique_ip' => '1' ) );
		$post_id = $this->make_post( 0 );

		$this->ajax_vote( $post_id );
		$this->ajax_vote( $post_id ); // No cookie sent this time.

		$this->assertSame( 1, $this->count_for( $post_id ) );
		$this->assertSame( 1, $this->vote_rows( $post_id ) );
	}

	/**
	 * IP tracking on, cookie cleared: unliking still removes the vote and lowers the count.
	 */
	public function test_unlike_from_same_ip_without_cookie_decrements() {
		$this->set_plugin_options( array( 'enable_unique_ip' => '1' ) );
		$post_id = $this->make_post( 0 );

		$this->ajax_vote( $post_id );
		$this->assertSame( 1, $this->count_for( $post_id ) );

		$this->ajax_vote( $post_id, true ); // No cookie sent.

		$this->assertSame( 0, $this->count_for( $post_id ) );
		$this->assertSame( 0, $this->vote_rows( $post_id ) );
	}

	/**
	 * Different IPs are separate votes.
	 */
	public function test_different_ips_get_separate_vote_rows() {
		$this->set_plugin_options( array( 'enable_unique_ip' => '1' ) );
		$post_id = $this->make_post( 0 );

		$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
		$this->ajax_vote( $post_id );
		$_SERVER['REMOTE_ADDR'] = '198.51.100.7';
		$this->ajax_vote( $post_id );

		$this->assertSame( 2, $this->vote_rows( $post_id ) );
		$this->assertSame( 2, $this->count_for( $post_id ) );
	}

	/**
	 * The stored IP is hashed, never the raw address.
	 */
	public function test_ip_is_stored_hashed() {
		global $wpdb;
		$this->set_plugin_options( array( 'enable_unique_ip' => '1' ) );
		$post_id = $this->make_post( 0 );

		$this->ajax_vote( $post_id );

		$stored = $wpdb->get_var( $wpdb->prepare( "SELECT ip FROM {$wpdb->prefix}irecommendthis_votes WHERE post_id = %d", $post_id ) ); // phpcs:ignore
		$this->assertNotSame( '203.0.113.10', $stored );
		$this->assertSame( Themeist_IRecommendThis_Public_Processor::anonymize_ip( '203.0.113.10' ), $stored );
	}

	/**
	 * Unlike decrements the count and removes the vote row.
	 */
	public function test_unlike_decrements_and_removes_vote_row() {
		$this->set_plugin_options( array( 'enable_unique_ip' => '1' ) );
		$post_id = $this->make_post( 0 );

		$this->ajax_vote( $post_id );
		$this->give_cookie( $post_id );
		$result = $this->ajax_vote( $post_id, true );

		$this->assertSame( 0, $this->count_for( $post_id ) );
		$this->assertSame( 0, $this->vote_rows( $post_id ) );
		$this->assertStringContainsString( 'count-zero', $result['body'] );
	}

	/**
	 * Unlike at zero never goes negative.
	 */
	public function test_unlike_at_zero_never_goes_negative() {
		$post_id = $this->make_post( 0 );

		$this->give_cookie( $post_id );
		$result = $this->ajax_vote( $post_id, true );

		$this->assertSame( 0, $this->count_for( $post_id ) );
		$this->assertStringContainsString( '>0</span>', $result['body'] );
	}

	/**
	 * Unlike without a cookie does not touch the count.
	 */
	public function test_unlike_without_cookie_does_not_decrement() {
		$post_id = $this->make_post( 3 );

		$this->ajax_vote( $post_id, true );

		$this->assertSame( 3, $this->count_for( $post_id ) );
	}

	/**
	 * Hide-zero adds the inline style to a zero count.
	 */
	public function test_hide_zero_hides_zero_count() {
		$this->set_plugin_options( array( 'hide_zero' => '1' ) );
		$post_id = $this->make_post( 1 );

		$this->give_cookie( $post_id );
		$result = $this->ajax_vote( $post_id, true );

		$this->assertSame(
			'<span class="irecommendthis-count count-zero" style="display: none;">0</span> <span class="irecommendthis-suffix">Like this</span>',
			$result['body']
		);
	}

	/**
	 * Missing nonce is rejected.
	 */
	public function test_missing_nonce_is_rejected() {
		$post_id = $this->make_post( 0 );

		$result = $this->ajax(
			array(
				'action'       => 'irecommendthis',
				'recommend_id' => (string) $post_id,
				'unrecommend'  => 'false',
			)
		);

		$this->assertSame( 'json', $result['kind'] );
		$this->assertFalse( $result['body']['success'] );
		$this->assertSame( 'invalid_nonce', $result['body']['data']['code'] );
		$this->assertSame( 0, $this->count_for( $post_id ) );
	}

	/**
	 * A bad nonce is rejected.
	 */
	public function test_bad_nonce_is_rejected() {
		$post_id = $this->make_post( 0 );

		$result = $this->ajax(
			array(
				'action'       => 'irecommendthis',
				'recommend_id' => (string) $post_id,
				'unrecommend'  => 'false',
				'nonce'        => 'not-a-real-nonce',
			)
		);

		$this->assertSame( 'json', $result['kind'] );
		$this->assertSame( 'invalid_nonce', $result['body']['data']['code'] );
		$this->assertSame( 0, $this->count_for( $post_id ) );
	}

	/**
	 * A nonce for another action is rejected.
	 */
	public function test_nonce_from_another_action_is_rejected() {
		$post_id = $this->make_post( 0 );

		$result = $this->ajax(
			array(
				'action'       => 'irecommendthis',
				'recommend_id' => (string) $post_id,
				'unrecommend'  => 'false',
				'nonce'        => wp_create_nonce( 'something-else' ),
			)
		);

		$this->assertSame( 'invalid_nonce', $result['body']['data']['code'] );
	}

	/**
	 * Non-existent post is rejected.
	 */
	public function test_nonexistent_post_is_rejected() {
		$result = $this->ajax_vote( 99999999 );

		$this->assertSame( 'json', $result['kind'] );
		$this->assertSame( 'invalid_post_id', $result['body']['data']['code'] );
	}

	/**
	 * Non-numeric, empty and zero IDs are rejected and write nothing.
	 *
	 * @dataProvider bad_ids
	 *
	 * @param string $bad_id Value sent as recommend_id.
	 */
	public function test_bad_post_ids_are_rejected( $bad_id ) {
		global $wpdb;
		$before_meta = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_recommended'" ); // phpcs:ignore

		$result = $this->ajax_vote( $bad_id );

		$this->assertSame( 'json', $result['kind'] );
		$this->assertFalse( $result['body']['success'] );
		$this->assertSame( 'invalid_post_id', $result['body']['data']['code'] );
		$this->assertSame(
			$before_meta,
			(int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_recommended'" ) // phpcs:ignore
		);
	}

	/**
	 * Bad ID values.
	 *
	 * @return array
	 */
	public function bad_ids() {
		return array(
			'letters'     => array( 'abc' ),
			'empty'       => array( '' ),
			'zero'        => array( '0' ),
			'sql'         => array( "'; DROP TABLE wp_posts; --" ),
			'array-ish'   => array( '[]' ),
			'huge'        => array( '99999999999999999999999' ),
		);
	}

	/**
	 * No post ID at all.
	 */
	public function test_missing_post_id_is_rejected() {
		$result = $this->ajax(
			array(
				'action'      => 'irecommendthis',
				'unrecommend' => 'false',
				'nonce'       => wp_create_nonce( 'irecommendthis-nonce' ),
			)
		);

		$this->assertSame( 'missing_post_id', $result['body']['data']['code'] );
	}

	/**
	 * The cookie check endpoint answers without needing a nonce.
	 */
	public function test_cookie_check_endpoint() {
		$result = $this->ajax(
			array(
				'action'       => 'irecommendthis',
				'cookie_check' => 'true',
			)
		);

		$this->assertTrue( $result['body']['success'] );
		$this->assertSame( 'complete', $result['body']['data']['cookie_check'] );
	}

	/**
	 * A like for a page of the same post type but a different post leaves other posts alone.
	 */
	public function test_like_only_changes_the_requested_post() {
		$one = $this->make_post( 2 );
		$two = $this->make_post( 7 );

		$this->ajax_vote( $one );

		$this->assertSame( 3, $this->count_for( $one ) );
		$this->assertSame( 7, $this->count_for( $two ) );
	}
}
