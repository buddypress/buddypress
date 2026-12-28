<?php

/**
 * @group notifications
 */
class BP_Tests_Notifications_BPNotificationsTemplate extends BP_UnitTestCase {
	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/6229
	 */
	public function test_pagination_params_in_url_should_be_passed_to_query() {
		$u = self::factory()->user->create();

		$notifications = array();
		for ( $i = 1; $i <= 6; $i++ ) {
			$notifications[] = self::factory()->notification->create( array(
				'component_name' => 'activity',
				'secondary_item_id' => $i,
				'user_id' => $u,
				'is_new' => true,
			) );
		}

		$_REQUEST['npage'] = 2;

		$template = new BP_Notifications_Template( array(
			'user_id' => $u,
			'is_new' => true,
			'per_page' => 2,
			'order_by' => 'id',
		) );

		unset( $_REQUEST['npage'] );

		// Check that the correct number of items are pulled up
		$expected = array( $notifications[3], $notifications[2] );
		$this->assertSame( $expected, wp_list_pluck( $template->notifications, 'id' ) );
	}

	/**
	 * A sort order sent as an array is ignored and the default sort order is used.
	 *
	 * @see https://buddypress.trac.wordpress.org/ticket/9381
	 *
	 * @return void
	 */
	public function test_sort_order_array_in_url_should_be_ignored() {
		$u = self::factory()->user->create();

		$_GET['sort_order'] = array( 'ASC' );

		$template = new BP_Notifications_Template(
			array(
				'user_id' => $u,
			)
		);

		unset( $_GET['sort_order'] );

		$this->assertSame( 'DESC', $template->sort_order );
	}

	/**
	 * A sort order sent as a string in the URL is still used.
	 *
	 * @see https://buddypress.trac.wordpress.org/ticket/9381
	 *
	 * @return void
	 */
	public function test_sort_order_string_in_url_should_be_used() {
		$u = self::factory()->user->create();

		$_GET['sort_order'] = 'ASC';

		$template = new BP_Notifications_Template(
			array(
				'user_id' => $u,
			)
		);

		unset( $_GET['sort_order'] );

		$this->assertSame( 'ASC', $template->sort_order );
	}
}
