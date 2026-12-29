<?php

/**
 * @group activity
 * @group notifications
 */
#[AllowDynamicProperties]
class BP_Tests_Activity_Notifications extends BP_UnitTestCase {
	protected $permalink_structure = '';
	protected $current_user;
	protected $u1;
	protected $u2;
	protected $a1;
	protected $a2;

	public function set_up() {
		parent::set_up();
		$this->permalink_structure = get_option( 'permalink_structure', '' );
		$this->current_user = get_current_user_id();
		$this->u1 = self::factory()->user->create();
		$this->u2 = self::factory()->user->create();
		wp_set_current_user( $this->u1 );

		/**
		 * Tests suite in WP < 4.0 does not include the WP_UnitTestCase->_restore_hooks() function
		 * When updating an activity, the following filter is fired to prevent sending more than one
		 * notification. Once we've reached this filter all at_mentions tests fails so we need to
		 * temporarly remove it and restore it in $this->tear_down()
		 */
		remove_filter( 'bp_activity_at_name_do_notifications', '__return_false' );
	}

	public function tear_down() {
		wp_set_current_user( $this->current_user );
		$this->set_permalink_structure( $this->permalink_structure );

		// Restore the filter
		add_filter( 'bp_activity_at_name_do_notifications', '__return_false' );

		parent::tear_down();
	}

	public function test_bp_activity_remove_screen_notifications_on_single_activity_permalink() {
		$this->set_permalink_structure( '/%postname%/' );
		$this->create_notifications();

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Double check it's there
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );
		$url = bp_members_get_user_url(
			$this->u1,
			array(
				'single_item_component' => bp_rewrites_get_slug( 'members', 'member_activity', bp_get_activity_slug() ),
				'single_item_action'    => $this->a1,
			)
		);

		// Go to the activity permalink page
		$this->go_to( $url );

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Should be empty
		$this->assertSame( array(), $notifications );
	}

	public function test_bp_activity_remove_screen_notifications_on_single_activity_permalink_logged_out() {
		$this->create_notifications();
		$this->set_permalink_structure( '/%postname%/' );

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Double check it's there
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		// Log out
		wp_set_current_user( 0 );

		// Go to the activity permalink page
		$this->go_to(
			bp_members_get_user_url(
				$this->u1,
				array(
					'single_item_component' => bp_rewrites_get_slug( 'members', 'member_activity', bp_get_activity_slug() ),
					'single_item_action'    => $this->a1,
				)
			)
		);

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Should be untouched
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		wp_set_current_user( $this->u1 );
	}

	public function test_bp_activity_remove_screen_notifications_on_single_activity_permalink_wrong_user() {
		$this->create_notifications();
		$this->set_permalink_structure( '/%postname%/' );

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Double check it's there
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		// Switch user
		wp_set_current_user( $this->u2 );

		// Go to the activity permalink page
		$this->go_to(
			bp_members_get_user_url(
				$this->u1,
				array(
					'single_item_component' => bp_rewrites_get_slug( 'members', 'member_activity', bp_get_activity_slug() ),
					'single_item_action'    => $this->a1,
				)
			)
		);

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Should be untouched
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		wp_set_current_user( $this->u1 );
	}

	public function test_bp_activity_remove_screen_notifications_on_mentions() {
		$this->create_notifications();
		$this->set_permalink_structure( '/%postname%/' );

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Double check it's there
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		// Go to the My Activity page
		$this->go_to(
			bp_members_get_user_url(
				$this->u1,
				array(
					'single_item_component' => bp_rewrites_get_slug( 'members', 'member_activity', bp_get_activity_slug() ),
					'single_item_action'    => bp_rewrites_get_slug( 'members', 'member_activity_mentions', 'mentions' ),
				)
			)
		);

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Should be empty
		$this->assertSame( array(), $notifications );
	}

	public function test_bp_activity_remove_screen_notifications_on_mentions_logged_out() {
		$this->create_notifications();
		$this->set_permalink_structure( '/%postname%/' );

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Double check it's there
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		// Log out
		wp_set_current_user( 0 );

		// Go to the My Activity page
		$this->go_to(
			bp_members_get_user_url(
				$this->u1,
				array(
					'single_item_component' => bp_rewrites_get_slug( 'members', 'member_activity', bp_get_activity_slug() ),
					'single_item_action'    => bp_rewrites_get_slug( 'members', 'member_activity_mentions', 'mentions' ),
				)
			)
		);

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Should be untouched
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		// clean up
		wp_set_current_user( $this->u1 );
	}

	public function test_bp_activity_remove_screen_notifications_on_mentions_wrong_user() {
		$this->create_notifications();
		$this->set_permalink_structure( '/%postname%/' );

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Double check it's there
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		// Log out
		wp_set_current_user( $this->u2 );

		// Go to the My Activity page
		$this->go_to(
			bp_members_get_user_url(
				$this->u1,
				array(
					'single_item_component' => bp_rewrites_get_slug( 'members', 'member_activity', bp_get_activity_slug() ),
					'single_item_action'    => bp_rewrites_get_slug( 'members', 'member_activity_mentions', 'mentions' ),
				)
			)
		);

		$notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		// Should be untouched
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		// clean up
		wp_set_current_user( $this->u1 );
	}

	public function test_bp_activity_at_mention_delete_notification() {
		$this->create_notifications();
		$this->set_permalink_structure( '/%postname%/' );

		$notifications = BP_Notifications_Notification::get( array(
			'item_id' => $this->a1,
		) );

		// Double check it's there
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );

		bp_activity_delete( array(
			'id' => $this->a1,
		) );

		$notifications = BP_Notifications_Notification::get( array(
			'item_id' => $this->a1,
		) );

		$this->assertEmpty( $notifications );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/6687
	 */
	public function test_bp_activity_remove_screen_notifications_on_new_mentions_cleared() {
		$this->create_notifications();

		$notifications = BP_Notifications_Notification::get( array(
			'item_id' => $this->a1,
		) );

		// Double check it's there
		$this->assertSame( array( $this->a1 ), wp_list_pluck( $notifications, 'item_id' ) );
		$this->assertSame( '1', bp_get_total_mention_count_for_user( $this->u1 ) );

		// Clear notifications for $this->u1
		bp_activity_clear_new_mentions( $this->u1 );

		$notifications = BP_Notifications_Notification::get( array(
			'item_id' => $this->a1,
		) );

		$this->assertEmpty( $notifications, 'Notifications should be cleared when new mention metas are removed' );
		$this->assertSame( '0', bp_get_total_mention_count_for_user( $this->u1 ) );
	}

	public function test_bp_get_total_mention_count_for_user_without_user() {
		$displayed_user_id                = bp_displayed_user_id();
		buddypress()->displayed_user->id = 0;

		try {
			$this->assertFalse( bp_get_total_mention_count_for_user() );
		} finally {
			buddypress()->displayed_user->id = $displayed_user_id;
		}
	}

	/**
	 * Creates two notifications for $u1, one of which is for mentions
	 */
	protected function create_notifications() {
		$u1_mentionname = bp_activity_get_user_mentionname( $this->u1 );
		$this->a1 = self::factory()->activity->create( array(
			'user_id' => $this->u2,
			'component' => buddypress()->activity->id,
			'type' => 'activity_update',
			'content' => sprintf( 'Hello! @%s', $u1_mentionname ),
		) );
		$u2_mentionname = bp_activity_get_user_mentionname( $this->u2 );
		$this->a2 = self::factory()->activity->create( array(
			'user_id' => $this->u1,
			'component' => buddypress()->activity->id,
			'type' => 'activity_update',
			'content' => sprintf( 'Hello! @%s', $u2_mentionname ),
		) );
	}

	public function test_bp_activity_format_notifications_new_at_mention() {
		$this->test_format_filter = array();

		// Current user is $this->u1, so $this->u2 posted the mention
		$a = self::factory()->activity->create( array(
			'user_id' => $this->u2,
			'component' => buddypress()->activity->id,
			'type' => 'activity_update',
			'content' => 'fake new_at_mention activity',
		) );

		add_filter( 'bp_activity_single_at_mentions_notification', array( $this, 'format_notification_filter' ), 10, 1 );
		add_filter( 'bp_activity_multiple_at_mentions_notification', array( $this, 'format_notification_filter' ), 10, 1 );

		$format_tests = array(
			'array_single'    => bp_activity_format_notifications( 'new_at_mention', $a, $this->u2, 1, 'array' ),
			'string_single'   => bp_activity_format_notifications( 'new_at_mention', $a, $this->u2, 1 ),
			'array_multiple'  => bp_activity_format_notifications( 'new_at_mention', $a, $this->u2, 2, 'array' ),
			'string_multiple' => bp_activity_format_notifications( 'new_at_mention', $a, $this->u2, 2 ),
		);

		remove_filter( 'bp_activity_single_at_mentions_notification', array( $this, 'format_notification_filter' ) );
		remove_filter( 'bp_activity_multiple_at_mentions_notification', array( $this, 'format_notification_filter' ) );

		$single = sprintf( __( '%1$s mentioned you', 'buddypress' ), bp_core_get_user_displayname( $this->u2 ) );
		$multiple = 'You have 2 new mentions';

		$this->assertStringContainsString( $single, $format_tests['string_single'] );
		$this->assertStringContainsString( $single, $format_tests['array_single']['text'] );
		$this->assertStringContainsString( $multiple, $format_tests['string_multiple'] );
		$this->assertStringContainsString( $multiple, $format_tests['array_multiple']['text'] );

		// Check filters
		$this->assertCount( 4, $this->test_format_filter );
	}

	public function format_notification_filter( $return ) {
		$this->test_format_filter[] = current_filter();
		return $return;
	}

	public function test_bp_activity_comment_add_notification() {
		$this->set_permalink_structure( '/%postname%/' );
		$a = self::factory()->activity->create( array(
			'user_id' => $this->u1,
			'component' => buddypress()->activity->id,
			'type' => 'activity_update',
			'content' => 'Please comment this activity.',
		) );

		$c = bp_activity_new_comment( array(
			'content'     => 'this is the comment',
			'user_id'     => $this->u2,
			'activity_id' => $a, // ID of the root activity item.
			'parent_id'   => false  // ID of a parent comment (optional).
		) );

		$u3 = self::factory()->user->create();

		$r3 = bp_activity_new_comment( array(
			'content'     => 'this is a reply to a comment',
			'user_id'     => $u3,
			'activity_id' => $a, // ID of the root activity item.
			'parent_id'   => $c  // ID of a parent comment (optional).
		) );

		$u1_notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) );

		$expected_commenters = array( $this->u2, $u3 );
		$this->assertSame( $expected_commenters, wp_list_pluck( $u1_notifications, 'secondary_item_id' ) );

		$u2_notifications = BP_Notifications_Notification::get( array(
			'user_id' => $this->u2,
		) );

		$expected_commenter = array( $u3 );
		$this->assertSame( $expected_commenter, wp_list_pluck( $u2_notifications, 'secondary_item_id' ) );

		// Attempt to mark 'update_reply' notifications as read for user 1.
		foreach ( $u1_notifications as $i => $n ) {
			$n = bp_activity_format_notifications( $n->component_action, $n->item_id, $n->secondary_item_id, 1, 'array', $n->id );
			if ( ! empty( $n['link'] ) ) {
				// Remove redirecter for unit tests.
				$n['link'] = str_replace( '/p/', '/', $n['link'] );

				// Attempt to clear the notification by going to the activity permalink.
				$this->go_to( $n['link'] );
			}
		}

		// Assert that notifications for user 1 are cleared and empty.
		$this->assertEmpty( BP_Notifications_Notification::get( array(
			'user_id' => $this->u1,
		) ) );

		// Attempt to mark 'comment_reply' notifications as read for user 2.
		wp_set_current_user( $this->u2 );
		foreach ( $u2_notifications as $i => $n ) {
			$n = bp_activity_format_notifications( $n->component_action, $n->item_id, $n->secondary_item_id, 1, 'array', $n->id );
			if ( ! empty( $n['link'] ) ) {
				// Remove redirecter for unit tests.
				$n['link'] = str_replace( '/p/', '/', $n['link'] );

				// Attempt to clear the notification by going to the activity permalink.
				$this->go_to( $n['link'] );
			}
		}

		// Assert that notifications for user 2 are cleared and empty.
		$this->assertEmpty( BP_Notifications_Notification::get( array(
			'user_id' => $this->u2,
		) ) );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/7135
	 */
	public function test_activity_reply_notifications_for_blog_comment_to_activity_comment_sync() {
		$old_user = get_current_user_id();
		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();
		$u3 = self::factory()->user->create();

		wp_set_current_user( $u1 );
		$userdata = get_userdata( $u1 );

		// let's use activity comments instead of single "new_blog_comment" activity items
		add_filter( 'bp_disable_blogforum_comments', '__return_false' );

		// Silence comment flood errors.
		add_filter( 'comment_flood_filter', '__return_false' );

		// create the blog post
		$post_id = self::factory()->post->create( array(
			'post_status' => 'publish',
			'post_type'   => 'post',
			'post_title'  => 'Test post',
		) );

		wp_set_current_user( $u2 );
		$userdata = get_userdata( $u2 );

		$c1 = wp_new_comment( array(
			'comment_post_ID'      => $post_id,
			'comment_author'       => $userdata->user_nicename,
			'comment_author_url'   => 'http://buddypress.org',
			'comment_author_email' => $userdata->user_email,
			'comment_content'      => 'this is a blog comment',
			'comment_type'         => '',
			'comment_parent'       => 0,
			'user_id'              => $u2,
		) );
		// Approve the comment
		self::factory()->comment->update_object( $c1, array( 'comment_approved' => 1 ) );

		wp_set_current_user( $u3 );
		$userdata = get_userdata( $u3 );

		$c2 = wp_new_comment( array(
			'comment_post_ID'      => $post_id,
			'comment_author'       => $userdata->user_nicename,
			'comment_author_url'   => 'http://buddypress.org',
			'comment_author_email' => $userdata->user_email,
			'comment_content'      => 'this is a blog comment',
			'comment_type'         => '',
			'comment_parent'       => $c1,
			'user_id'              => $u3,
		) );
		// Approve the comment
		self::factory()->comment->update_object( $c2, array( 'comment_approved' => 1 ) );

		// Get activity IDs.
		$ac1 = get_comment_meta( $c1, 'bp_activity_comment_id', true );
		$ac2 = get_comment_meta( $c2, 'bp_activity_comment_id', true );

		// Check if notifications exists for user 1.
		$n1 = BP_Notifications_Notification::get( array(
			'component_name' => 'activity',
			'user_id'        => $u1
		) );
		$this->assertCount( 2, $n1 );
		$this->assertSame(
			wp_parse_id_list( array( $ac1, $ac2 ) ),
			wp_list_pluck( $n1, 'item_id' )
		);

		// Check if notification exists for user 2.
		$n2 = BP_Notifications_Notification::get( array(
			'component_action' => 'comment_reply',
			'item_id'          => $ac2,
			'user_id'          => $u2
		) );
		$this->assertNotEmpty( $n2 );

		// Reset.
		wp_set_current_user( $old_user );
		remove_filter( 'bp_disable_blogforum_comments', '__return_false' );
		remove_filter( 'comment_flood_filter', '__return_false' );
	}

	/**
	 * @ticket BP9383
	 */
	public function test_bp_activity_at_message_notification_with_a_notification_of_another_component_for_the_same_item_id() {
		$a = self::factory()->activity->create(
			array(
				'user_id'   => $this->u1,
				'component' => 'activity',
				'type'      => 'activity_update',
			)
		);

		// A notification of another component whose item ID has the same value.
		bp_notifications_add_notification(
			array(
				'user_id'          => $this->u2,
				'item_id'          => $a,
				'component_name'   => 'friends',
				'component_action' => 'friendship_accepted',
			)
		);

		bp_activity_at_message_notification( $a, $this->u2 );

		$notifications = BP_Notifications_Notification::get(
			array(
				'user_id'          => $this->u2,
				'component_name'   => 'activity',
				'component_action' => 'new_at_mention',
			)
		);

		$this->assertSame( array( $a ), wp_list_pluck( $notifications, 'item_id' ) );
	}

	/**
	 * @ticket BP9383
	 */
	public function test_bp_activity_at_message_notification_only_once_for_the_same_activity() {
		$a = self::factory()->activity->create(
			array(
				'user_id'   => $this->u1,
				'component' => 'activity',
				'type'      => 'activity_update',
			)
		);

		$sent = did_action( 'bp_activity_sent_mention_email' );

		bp_activity_at_message_notification( $a, $this->u2 );
		bp_activity_at_message_notification( $a, $this->u2 );

		$notifications = BP_Notifications_Notification::get(
			array(
				'user_id'        => $this->u2,
				'component_name' => 'activity',
			)
		);

		$this->assertSame( array( $a ), wp_list_pluck( $notifications, 'item_id' ) );

		// The second call doesn't send the mention email again.
		$this->assertSame( $sent + 1, did_action( 'bp_activity_sent_mention_email' ) );
	}
}
