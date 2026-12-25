<?php
/**
 * Groups request input tests.
 *
 * @package BuddyPress
 * @subpackage GroupsTests
 */

/**
 * Tests that the group handlers ignore malformed request input.
 *
 * @group groups
 * @group core
 */
class BP_Tests_Groups_Request_Input extends BP_UnitTestCase {

	/**
	 * Original POST data.
	 *
	 * @var array
	 */
	private $post;

	/**
	 * Original request data.
	 *
	 * @var array
	 */
	private $request;

	/**
	 * Original request method.
	 *
	 * @var string
	 */
	private $request_method;

	/**
	 * Stashes the request globals.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		$this->post           = $_POST;
		$this->request        = $_REQUEST;
		$this->request_method = $_SERVER['REQUEST_METHOD'];
	}

	/**
	 * Restores the request globals.
	 *
	 * @return void
	 */
	public function tear_down() {
		$_POST                     = $this->post;
		$_REQUEST                  = $this->request;
		$_SERVER['REQUEST_METHOD'] = $this->request_method;

		parent::tear_down();
	}

	/**
	 * Loads a URL, then runs a handler with POST data and tells if it ended with a redirect.
	 *
	 * @param string   $url      URL to visit.
	 * @param array    $data     POST data.
	 * @param string   $nonce    Nonce action.
	 * @param callable $callback Handler to run with the POST data.
	 * @return bool Whether the handler redirected.
	 */
	private function post_to( $url, $data, $nonce, $callback ) {
		$this->go_to( $url );

		$data['_wpnonce']          = wp_create_nonce( $nonce );
		$_POST                     = $data;
		$_REQUEST                  = $data;
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$stop_at_redirect = static function () {
			throw new Exception( 'redirected' );
		};

		add_filter( 'wp_redirect', $stop_at_redirect );

		$redirected = false;
		try {
			$callback();
		} catch ( Exception $e ) {
			$redirected = 'redirected' === $e->getMessage();
		}

		remove_filter( 'wp_redirect', $stop_at_redirect );

		return $redirected;
	}

	/**
	 * Group details that are arrays should be rejected when a group is created.
	 *
	 * @see https://buddypress.trac.wordpress.org/ticket/9372
	 *
	 * @dataProvider data_group_detail_fields
	 *
	 * @param string $field Name of the posted field that holds an array.
	 *
	 * @return void
	 */
	public function test_groups_action_create_group_should_reject_array_group_details( $field ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$data           = array(
			'save'       => 'Next Step',
			'group-name' => 'Group name',
			'group-desc' => 'Group description',
		);
		$data[ $field ] = array( 'x' );

		$create_url = bp_groups_get_create_url( array( 'group-details' ) );
		$redirected = $this->post_to( $create_url, $data, 'groups_create_save_group-details', 'groups_action_create_group' );

		$this->assertTrue( $redirected, 'The request should end with a redirect to the create screen.' );
		$this->assertSame( 0, groups_get_total_group_count(), 'No group should be created.' );
	}

	/**
	 * Group details that are arrays should be rejected when a group is edited.
	 *
	 * @see https://buddypress.trac.wordpress.org/ticket/9372
	 *
	 * @dataProvider data_group_detail_fields
	 *
	 * @param string $field Name of the posted field that holds an array.
	 *
	 * @return void
	 */
	public function test_groups_screen_group_admin_edit_details_should_reject_array_group_details( $field ) {
		$user_id  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$group_id = self::factory()->group->create(
			array(
				'creator_id'  => $user_id,
				'name'        => 'Original name',
				'description' => 'Original description',
			)
		);
		wp_set_current_user( $user_id );

		$data           = array(
			'save'       => 'Save Changes',
			'group-name' => 'New name',
			'group-desc' => 'New description',
		);
		$data[ $field ] = array( 'x' );

		require_once buddypress()->plugin_dir . 'bp-groups/screens/single/admin/edit-details.php';

		$group = groups_get_group( $group_id );
		$url   = wp_specialchars_decode( bp_get_group_manage_url( $group, bp_groups_get_path_chunks( array( 'edit-details' ), 'manage' ) ) );
		$redirected = $this->post_to( $url, $data, 'groups_edit_group_details', 'groups_screen_group_admin_edit_details' );

		$this->assertTrue( $redirected, 'The request should end with a redirect to the details screen.' );

		$group = groups_get_group( $group_id );
		$this->assertSame( 'Original name', $group->name );
		$this->assertSame( 'Original description', $group->description );
	}

	/**
	 * Data provider for the group detail tests.
	 *
	 * @return array[] Names of the posted fields.
	 */
	public function data_group_detail_fields() {
		return array(
			'name'        => array( 'group-name' ),
			'description' => array( 'group-desc' ),
		);
	}
}
