<?php

/**
 * @group activity
 */
class BP_Tests_Activity_Filters extends BP_UnitTestCase {

	public function test_bp_activity_at_name_filter() {
		$u1 = self::factory()->user->create( array(
			'user_login' => 'foobarbaz',
			'user_nicename' => 'foobarbaz',
		) );

		$u2 = self::factory()->user->create( array(
			'user_login' => 'foo2',
			'user_nicename' => 'foo2',
		) );

		$u1_mention_name = bp_activity_get_user_mentionname( $u1 );
		$u1_domain = bp_members_get_user_url( $u1 );
		$u2_mention_name = bp_activity_get_user_mentionname( $u2 );
		$u2_domain = bp_members_get_user_url( $u2 );

		// mentions normal text should be replaced
		$at_name_in_text = sprintf( 'Hello @%s', $u1_mention_name );
		$at_name_in_text_final = "Hello <a class='bp-suggestions-mention' href='" . $u1_domain . "' rel='nofollow'>@$u1_mention_name</a>";
		$this->assertSame( $at_name_in_text_final, bp_activity_at_name_filter( $at_name_in_text ) );

		// mentions inside links sholudn't be replaced
		// inside href
		$at_name_in_mailto = sprintf( "Send messages to <a href='mail@%s.com'>Foo Bar Baz</a>", $u1_mention_name );
		$at_name_in_mailto_final = sprintf( "Send messages to <a href='mail@%s.com'>Foo Bar Baz</a>", $u1_mention_name );
		$this->assertSame( $at_name_in_mailto_final, bp_activity_at_name_filter( $at_name_in_mailto ) );

		// inside linked text
		$at_name_in_link = sprintf( '<a href="https://twitter.com/%1$s">@%1$s</a>', $u1_mention_name );
		$at_name_in_link_final = sprintf( '<a href="https://twitter.com/%1$s">@%1$s</a>', $u1_mention_name );
		$this->assertSame( $at_name_in_link_final, bp_activity_at_name_filter( $at_name_in_link ) );

		// Don't link non-existent users
		$text = "Don't link @non @existent @users";
		$this->assertSame( $text, bp_activity_at_name_filter( $text ) );

		// Don't link the domain name of the site
		preg_match( '|https?://([^/]+)|', home_url(), $matches );
		if ( ! empty( $matches[1] ) ) {
			$text = $matches[1] . " Don't link the domain name " . $matches[1];
		}
		$this->assertSame( $text, bp_activity_at_name_filter( $text ) );

		// Multiples
		$at_name_in_mailto = sprintf( "Send messages to @%s <a href='mail@%s.com'>Foo Bar Baz</a>. Please CC <a href='http://twitter.com/foo2'>@foo2</a>.", $u1_mention_name, $u1_mention_name, $u2_mention_name, $u2_mention_name );
		$at_name_in_mailto_final = sprintf( 'Send messages to <a class=\'bp-suggestions-mention\' href=\'%s\' rel=\'nofollow\'>@%s</a> <a href=\'mail@%s.com\'>Foo Bar Baz</a>. Please CC <a href=\'http://twitter.com/%s\'>@%s</a>.', $u1_domain, $u1_mention_name, $u1_mention_name, $u2_mention_name, $u2_mention_name );
		$this->assertSame( $at_name_in_mailto_final, bp_activity_at_name_filter( $at_name_in_mailto ) );
	}

	/**
	 * @ticket BP9384
	 */
	public function test_bp_activity_at_name_filter_should_not_link_a_name_that_starts_a_hyphenated_name() {
		$u1 = self::factory()->user->create(
			array(
				'user_login'    => 'bert',
				'user_nicename' => 'bert',
			)
		);
		$u2 = self::factory()->user->create(
			array(
				'user_login'    => 'bert-smith',
				'user_nicename' => 'bert-smith',
			)
		);

		$expected = sprintf(
			"Hi <a class='bp-suggestions-mention' href='%s' rel='nofollow'>@bert</a> and <a class='bp-suggestions-mention' href='%s' rel='nofollow'>@bert-smith</a>",
			bp_members_get_user_url( $u1 ),
			bp_members_get_user_url( $u2 )
		);

		$this->assertSame( $expected, bp_activity_at_name_filter( 'Hi @bert and @bert-smith' ) );
	}

	/**
	 * @ticket BP9384
	 */
	public function test_bp_activity_at_name_filter_should_not_link_a_name_followed_by_hyphens_or_dots() {
		add_filter( 'bp_is_username_compatibility_mode', '__return_true' );

		$u1 = self::factory()->user->create( array( 'user_login' => 'bert' ) );
		$u2 = self::factory()->user->create( array( 'user_login' => 'bert--smith' ) );
		$u3 = self::factory()->user->create( array( 'user_login' => 'bert.jones' ) );

		$expected = sprintf(
			"Hi <a class='bp-suggestions-mention' href='%s' rel='nofollow'>@bert</a>, <a class='bp-suggestions-mention' href='%s' rel='nofollow'>@bert--smith</a> and <a class='bp-suggestions-mention' href='%s' rel='nofollow'>@bert.jones</a>.",
			bp_members_get_user_url( $u1 ),
			bp_members_get_user_url( $u2 ),
			bp_members_get_user_url( $u3 )
		);
		$filtered = bp_activity_at_name_filter( 'Hi @bert, @bert--smith and @bert.jones.' );

		remove_filter( 'bp_is_username_compatibility_mode', '__return_true' );

		$this->assertSame( $expected, $filtered );
	}

	/**
	 * @ticket BP9384
	 */
	public function test_bp_activity_at_name_filter_should_not_link_names_in_urls_or_tags() {
		$u1 = self::factory()->user->create(
			array(
				'user_login'    => 'bert',
				'user_nicename' => 'bert',
			)
		);

		$text     = 'Read https://medium.com/@bert/post-1 and www.youtube.com/@bert <img src="https://cdn.example.org/@bert/a.jpg" alt="" /> <a href="https://www.youtube.com/@bert">channel</a> <A HREF="https://example.org">@bert</A> by @bert';
		$expected = sprintf(
			"Read https://medium.com/@bert/post-1 and www.youtube.com/@bert <img src=\"https://cdn.example.org/@bert/a.jpg\" alt=\"\" /> <a href=\"https://www.youtube.com/@bert\">channel</a> <A HREF=\"https://example.org\">@bert</A> by <a class='bp-suggestions-mention' href='%s' rel='nofollow'>@bert</a>",
			bp_members_get_user_url( $u1 )
		);

		$this->assertSame( $expected, bp_activity_at_name_filter( $text ) );
	}

	/**
	 * @ticket BP9384
	 */
	public function test_bp_activity_find_mentions_should_ignore_names_in_urls_or_tags() {
		$u1 = self::factory()->user->create(
			array(
				'user_login'    => 'bert',
				'user_nicename' => 'bert',
			)
		);

		$this->assertFalse( bp_activity_find_mentions( 'Read https://medium.com/@bert/post-1 and WWW.youtube.com/@bert <IMG SRC="https://cdn.example.org/@bert/a.jpg" alt="" />' ) );
		$this->assertSame( array( $u1 => 'bert' ), bp_activity_find_mentions( 'Read https://medium.com/@bert/post-1 by @bert' ) );
	}

	/**
	 * @ticket BP9384
	 */
	public function test_bp_activity_mentions_should_end_a_url_at_a_non_breaking_space() {
		$u1 = self::factory()->user->create(
			array(
				'user_login'    => 'bert',
				'user_nicename' => 'bert',
			)
		);

		$this->assertSame( array( $u1 => 'bert' ), bp_activity_find_mentions( 'Read https://example.org/post&nbsp;@bert' ) );
		$this->assertSame( array( $u1 => 'bert' ), bp_activity_find_mentions( 'Read https://example.org/post&#160;@bert' ) );
		$this->assertSame( array( $u1 => 'bert' ), bp_activity_find_mentions( 'Read https://example.org/post&#xA0;@bert' ) );
		$this->assertSame( array( $u1 => 'bert' ), bp_activity_find_mentions( "Read https://example.org/post\u{00A0}@bert" ) );
		$this->assertFalse( bp_activity_find_mentions( 'Read https://example.org/?a=1&b=@bert' ) );

		$text     = 'Read https://example.org/post&nbsp;@bert and https://example.org/?a=1&b=@bert';
		$expected = sprintf(
			"Read https://example.org/post&nbsp;<a class='bp-suggestions-mention' href='%s' rel='nofollow'>@bert</a> and https://example.org/?a=1&b=@bert",
			bp_members_get_user_url( $u1 )
		);

		$this->assertSame( $expected, bp_activity_at_name_filter( $text ) );
	}

	/**
	 * @ticket BP9384
	 */
	public function test_bp_activity_at_name_filter_should_keep_the_content_when_the_pattern_fails() {
		self::factory()->user->create(
			array(
				'user_login'    => 'nbspguard',
				'user_nicename' => 'nbspguard',
			)
		);

		// With a low backtrack limit, a URL with many ampersands makes the pattern fail.
		$limit = ini_get( 'pcre.backtrack_limit' );
		ini_set( 'pcre.backtrack_limit', '100' );

		$text = 'Hi @nbspguard see @xhttps://example.org/?' . str_repeat( 'a=1&amp;', 200 );
		try {
			$filtered = bp_activity_at_name_filter( $text );
		} finally {
			ini_set( 'pcre.backtrack_limit', $limit );
		}

		$this->assertSame( $text, $filtered );
	}

	/**
	 * @ticket BP9384
	 */
	public function test_bp_activity_at_name_filter_updates_should_not_link_a_mention_again() {
		$u1 = self::factory()->user->create();
		self::factory()->user->create(
			array(
				'user_login'    => 'bert',
				'user_nicename' => 'bert',
			)
		);

		$activity_id = bp_activity_post_update(
			array(
				'user_id' => $u1,
				'content' => 'Hi @bert',
			)
		);

		$activity = new BP_Activity_Activity( $activity_id );
		$activity->save();

		$activity = new BP_Activity_Activity( $activity_id );

		$this->assertSame( 1, substr_count( $activity->content, '<a ' ) );
	}
}
