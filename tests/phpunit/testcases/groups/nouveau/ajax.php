<?php

/**
 * @group groups
 * @group nouveau
 */
class BP_Tests_Groups_Nouveau_Ajax extends BP_UnitTestCase {

	protected $admin_id;
	protected $member_id;
	protected $creator_id;

	public function set_up() {
		parent::set_up();

		// Grants the capability directly, as administrators cannot moderate the network on multisite.
		$this->admin_id   = self::factory()->user->create();
		$this->member_id  = self::factory()->user->create();
		$this->creator_id = self::factory()->user->create();
		get_userdata( $this->admin_id )->add_cap( 'bp_moderate' );

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ) );
	}

	public function tear_down() {
		unset( $_POST['action'], $_POST['item_id'], $_POST['nonce'], $_POST['_wpnonce'] );
		$_SERVER['REQUEST_METHOD'] = 'GET';

		parent::tear_down();
	}

	public function get_die_handler() {
		return function () {
			throw new WPDieException( 'Response sent.' );
		};
	}

	/**
	 * Clicks a group button on a groups screen of the member, as the administrator.
	 *
	 * @param string $screen   Groups screen of the member.
	 * @param string $action   Action of the button.
	 * @param int    $group_id Group ID.
	 * @return array The response.
	 */
	protected function click_button( $screen, $action, $group_id ) {
		self::set_current_user( $this->admin_id );
		$this->go_to(
			bp_members_get_user_url(
				$this->member_id,
				bp_members_get_path_chunks( array( bp_get_groups_slug(), $screen ) )
			)
		);

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['action']           = $action;
		$_POST['item_id']          = $group_id;
		$_POST['nonce']            = wp_create_nonce( 'bp_nouveau_groups' );
		$_POST['_wpnonce']         = wp_create_nonce( $action );

		ob_start();
		try {
			bp_nouveau_ajax_joinleave_group();
		} catch ( WPDieException $e ) {
			unset( $e );
		}

		return json_decode( ob_get_clean(), true );
	}

	public function test_admin_can_join_a_group_from_the_groups_of_a_member() {
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->creator_id ) );
		groups_update_groupmeta( $group_id, 'invite_status', 'members' );
		self::add_user_to_group( $this->member_id, $group_id );

		$response = $this->click_button( 'my-groups', 'groups_join_group', $group_id );

		$this->assertTrue( $response['success'] );
		$this->assertNotEmpty( groups_is_user_member( $this->admin_id, $group_id ) );
	}

	public function test_admin_requests_own_membership_from_the_groups_of_a_member() {
		$group_id = self::factory()->group->create(
			array(
				'creator_id' => $this->creator_id,
				'status'     => 'private',
			)
		);
		self::add_user_to_group( $this->member_id, $group_id );

		$response = $this->click_button( 'my-groups', 'groups_request_membership', $group_id );

		$this->assertTrue( $response['success'] );
		$this->assertNotEmpty( groups_check_for_membership_request( $this->admin_id, $group_id ) );
		$this->assertEmpty( groups_check_for_membership_request( $this->member_id, $group_id ) );
	}

	public function test_admin_can_accept_own_invite_from_the_groups_of_a_member() {
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->creator_id ) );
		self::add_user_to_group( $this->member_id, $group_id );
		groups_invite_user(
			array(
				'user_id'     => $this->admin_id,
				'group_id'    => $group_id,
				'inviter_id'  => $this->creator_id,
				'send_invite' => 1,
			)
		);

		$response = $this->click_button( 'my-groups', 'groups_accept_invite', $group_id );

		$this->assertTrue( $response['success'] );
		$this->assertNotEmpty( groups_is_user_member( $this->admin_id, $group_id ) );
	}

	public function test_admin_can_accept_an_invite_for_a_member() {
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->creator_id ) );
		groups_invite_user(
			array(
				'user_id'     => $this->member_id,
				'group_id'    => $group_id,
				'inviter_id'  => $this->creator_id,
				'send_invite' => 1,
			)
		);

		$response = $this->click_button( 'invites', 'groups_accept_invite', $group_id );

		$this->assertTrue( $response['success'] );
		$this->assertNotEmpty( groups_is_user_member( $this->member_id, $group_id ) );
		$this->assertEmpty( groups_is_user_member( $this->admin_id, $group_id ) );
	}
}
