<?php
/**
 * Tests for shortcodes, widget and settings.
 *
 * @package IRecommendThis
 */

/**
 * Output tests.
 */
class Test_IRT_Output extends IRT_Test_Case {

	/**
	 * [irecommendthis id=X] renders a button for post X.
	 */
	public function test_shortcode_renders_button_for_given_id() {
		$post_id = $this->make_post( 2 );

		$html = do_shortcode( '[irecommendthis id=' . $post_id . ']' );

		$this->assertStringContainsString( 'data-post-id="' . $post_id . '"', $html );
		$this->assertStringContainsString( 'irecommendthis-post-' . $post_id, $html );
		$this->assertStringContainsString( '<span class="irecommendthis-count">2</span>', $html );
		$this->assertStringContainsString( 'class="irecommendthis-wrapper"', $html );
		$this->assertStringContainsString( 'title="Like this"', $html );
		$this->assertStringNotContainsString( ' active', $html );
	}

	/**
	 * Button is active when the visitor holds the cookie.
	 */
	public function test_shortcode_button_is_active_with_cookie() {
		$post_id = $this->make_post( 1 );
		$this->give_cookie( $post_id );

		$html = do_shortcode( '[irecommendthis id=' . $post_id . ']' );

		$this->assertStringContainsString( 'irecommendthis active irecommendthis-post-' . $post_id, $html );
		$this->assertStringContainsString( 'aria-label="Unlike this"', $html );
	}

	/**
	 * Two shortcodes for the same post give two buttons with the same post ID.
	 */
	public function test_three_buttons_for_same_post_share_data_post_id() {
		$post_id = $this->make_post( 0 );

		$html = do_shortcode( str_repeat( '[irecommendthis id=' . $post_id . ' wrapper=false]', 3 ) );

		$this->assertSame( 3, substr_count( $html, 'data-post-id="' . $post_id . '"' ) );
		$this->assertStringNotContainsString( 'irecommendthis-wrapper', $html );
	}

	/**
	 * Top posts are ordered by count and respect number.
	 */
	public function test_top_posts_orders_by_count_and_respects_number() {
		$this->make_post( 5, 'Irt Five' );
		$this->make_post( 9, 'Irt Nine' );
		$this->make_post( 1, 'Irt One' );
		$this->make_post( 3, 'Irt Three' );

		$html = do_shortcode( '[irecommendthis_top_posts number=3]' );

		$this->assertSame( 3, substr_count( $html, '<li>' ) );
		$nine  = strpos( $html, 'Irt Nine' );
		$five  = strpos( $html, 'Irt Five' );
		$three = strpos( $html, 'Irt Three' );
		$this->assertNotFalse( $nine );
		$this->assertNotFalse( $five );
		$this->assertNotFalse( $three );
		$this->assertTrue( $nine < $five && $five < $three, 'Expected order 9, 5, 3' );
		$this->assertStringNotContainsString( 'Irt One', $html );
		$this->assertStringContainsString( '>9</span>', $html );
	}

	/**
	 * Top posts: counts of ten or more sort as numbers, not text.
	 */
	public function test_top_posts_sorts_numerically() {
		$this->make_post( 9, 'Irt Small' );
		$this->make_post( 10, 'Irt Big' );

		$html = do_shortcode( '[irecommendthis_top_posts number=2]' );

		$this->assertTrue( strpos( $html, 'Irt Big' ) < strpos( $html, 'Irt Small' ) );
	}

	/**
	 * Top posts: show_count=0 hides counts and wrapper works.
	 */
	public function test_top_posts_show_count_and_wrapper() {
		$this->make_post( 4, 'Irt Wrapped' );

		$html = do_shortcode( '[irecommendthis_top_posts number=1 show_count=0 wrapper=ul container=li]' );

		$this->assertStringStartsWith( '<ul class="irecommendthis-top-posts">', $html );
		$this->assertStringNotContainsString( 'class="votes"', $html );
	}

	/**
	 * Top posts: ignores unpublished posts.
	 */
	public function test_top_posts_ignores_drafts() {
		$draft = self::factory()->post->create(
			array(
				'post_status' => 'draft',
				'post_title'  => 'Irt Draft',
			)
		);
		update_post_meta( $draft, '_recommended', 50 );

		$html = do_shortcode( '[irecommendthis_top_posts number=10]' );

		$this->assertStringNotContainsString( 'Irt Draft', $html );
	}

	/**
	 * Top posts: other post types are excluded by default.
	 */
	public function test_top_posts_filters_by_post_type() {
		$page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Irt Page',
			)
		);
		update_post_meta( $page, '_recommended', 40 );

		$this->assertStringNotContainsString( 'Irt Page', do_shortcode( '[irecommendthis_top_posts]' ) );
		$this->assertStringContainsString( 'Irt Page', do_shortcode( '[irecommendthis_top_posts post_type=page]' ) );
	}

	/**
	 * Most Recommended widget lists posts by count.
	 */
	public function test_widget_lists_posts_by_count() {
		$this->make_post( 2, 'Irt W Two' );
		$this->make_post( 8, 'Irt W Eight' );
		$this->make_post( 5, 'Irt W Five' );
		$this->make_post( 1, 'Irt W One' );

		$widget = new Themeist_IRecommendThis_Widget_Most_Recommended();
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '<section>',
				'after_widget'  => '</section>',
				'before_title'  => '<h2>',
				'after_title'   => '</h2>',
			),
			array(
				'title'           => 'Top',
				'number_of_posts' => 3,
				'show_count'      => true,
			)
		);
		$html = ob_get_clean();

		$this->assertStringContainsString( '<h2><span class="irecommendthis-widget-title">Top</span></h2>', $html );
		$this->assertSame( 3, substr_count( $html, '<li>' ) );
		$eight = strpos( $html, 'Irt W Eight' );
		$five  = strpos( $html, 'Irt W Five' );
		$two   = strpos( $html, 'Irt W Two' );
		$this->assertTrue( $eight < $five && $five < $two, 'Expected order 8, 5, 2' );
		$this->assertFalse( strpos( $html, 'Irt W One' ) );
		$this->assertStringContainsString( '(8)', $html );
	}

	/**
	 * Widget can hide counts.
	 */
	public function test_widget_can_hide_counts() {
		$this->make_post( 6, 'Irt W Hidden' );

		$widget = new Themeist_IRecommendThis_Widget_Most_Recommended();
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			),
			array(
				'number_of_posts' => 1,
				'show_count'      => false,
			)
		);
		$html = ob_get_clean();

		$this->assertStringContainsString( 'Irt W Hidden', $html );
		$this->assertStringNotContainsString( '(6)', $html );
	}

	/**
	 * Widget settings are sanitized.
	 */
	public function test_widget_update_sanitizes() {
		$widget = new Themeist_IRecommendThis_Widget_Most_Recommended();

		$out = $widget->update(
			array(
				'title'           => '<script>alert(1)</script>Best',
				'number_of_posts' => '-7',
				'show_count'      => '1',
			),
			array()
		);

		$this->assertSame( 'Best', $out['title'] );
		$this->assertSame( 7, $out['number_of_posts'] );
		$this->assertTrue( $out['show_count'] );
	}

	/**
	 * Settings sanitization.
	 */
	public function test_settings_validation_sanitizes_input() {
		$settings = new Themeist_IRecommendThis_Admin_Settings();

		$out = $settings->validate_settings(
			array(
				'add_to_posts'     => 'yes',
				'text_one_suffix'  => '<b>Like</b><script>x</script>',
				'link_title_new'   => "  Like\nthis  ",
				'enable_unique_ip' => '',
				'hide_zero'        => '1',
			)
		);

		$this->assertSame( '1', $out['add_to_posts'] );
		$this->assertSame( '0', $out['add_to_other'] );
		$this->assertSame( 'Like', $out['text_one_suffix'] );
		$this->assertSame( 'Like this', $out['link_title_new'] );
		$this->assertSame( '0', $out['enable_unique_ip'] );
		$this->assertSame( '1', $out['hide_zero'] );
		$this->assertSame( '', $out['text_more_suffix'] );
	}

	/**
	 * Settings are registered with the validate callback.
	 */
	public function test_settings_saved_through_option_api_are_sanitized() {
		global $wp_registered_settings;
		do_action( 'admin_init' );

		$this->assertArrayHasKey( 'irecommendthis_settings', $wp_registered_settings );
		$out = sanitize_option( 'irecommendthis_settings', array( 'text_zero_suffix' => '<i>Zero</i>' ) );
		$this->assertSame( 'Zero', $out['text_zero_suffix'] );
	}
}
