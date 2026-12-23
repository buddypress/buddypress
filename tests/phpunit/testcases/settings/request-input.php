<?php
/**
 * Settings request input tests.
 *
 * @package BuddyPress
 * @subpackage SettingsTests
 */

/**
 * Tests that the General Settings handler ignores malformed request input.
 *
 * @group settings
 * @group core
 */
class BP_Tests_Settings_Request_Input extends BP_UnitTestCase {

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
	 * Submits the General Settings form and tells if the handler ended with a redirect.
	 *
	 * @param int   $user_id ID of the user who submits the form.
	 * @param array $data    POST data.
	 * @return bool Whether the handler redirected.
	 */
	private function submit_general_settings( $user_id, $data ) {
		wp_set_current_user( $user_id );

		$url = wp_specialchars_decode(
			bp_members_get_user_url(
				$user_id,
				bp_members_get_path_chunks( array( bp_get_settings_slug(), 'general' ) )
			)
		);
		$this->go_to( $url );

		$data['_wpnonce']          = wp_create_nonce( 'bp_settings_general' );
		$_POST                     = $data;
		$_REQUEST                  = $data;
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$stop_at_redirect = static function () {
			throw new Exception( 'redirected' );
		};

		add_filter( 'wp_redirect', $stop_at_redirect );

		$redirected = false;
		try {
			bp_settings_action_general();
		} catch ( Exception $e ) {
			$redirected = 'redirected' === $e->getMessage();
		}

		remove_filter( 'wp_redirect', $stop_at_redirect );

		return $redirected;
	}

	/**
	 * An email address that is an array should not change the email or cause an error.
	 *
	 * @see https://buddypress.trac.wordpress.org/ticket/9373
	 *
	 * @return void
	 */
	public function test_bp_settings_action_general_should_ignore_array_email() {
		$user_id = self::factory()->user->create(
			array(
				'role'       => 'administrator',
				'user_email' => 'original@example.com',
			)
		);

		$redirected = $this->submit_general_settings(
			$user_id,
			array(
				'submit' => 'Save Changes',
				'email'  => array( 'x' ),
			)
		);

		$this->assertTrue( $redirected, 'The request should end with a redirect to the settings screen.' );
		$this->assertSame( 'original@example.com', get_userdata( $user_id )->user_email );
	}

	/**
	 * A current password that is an array should not be accepted and should not cause an error.
	 *
	 * @see https://buddypress.trac.wordpress.org/ticket/9373
	 *
	 * @return void
	 */
	public function test_bp_settings_action_general_should_reject_array_current_password() {
		$user_id = self::factory()->user->create(
			array(
				'role'       => 'subscriber',
				'user_email' => 'original@example.com',
			)
		);

		$redirected = $this->submit_general_settings(
			$user_id,
			array(
				'submit' => 'Save Changes',
				'email'  => 'changed@example.com',
				'pwd'    => array( 'x' ),
			)
		);

		$this->assertTrue( $redirected, 'The request should end with a redirect to the settings screen.' );
		$this->assertSame( 'original@example.com', get_userdata( $user_id )->user_email );
	}

	/**
	 * New passwords that are arrays should not change the password and should not cause an error.
	 *
	 * @see https://buddypress.trac.wordpress.org/ticket/9373
	 *
	 * @return void
	 */
	public function test_bp_settings_action_general_should_ignore_array_new_passwords() {
		$user_id  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$userdata = get_userdata( $user_id );
		$old_hash = $userdata->user_pass;

		$redirected = $this->submit_general_settings(
			$user_id,
			array(
				'submit' => 'Save Changes',
				'email'  => $userdata->user_email,
				'pass1'  => array( 'a-new-Password-123!' ),
				'pass2'  => array( 'a-new-Password-123!' ),
			)
		);

		$this->assertTrue( $redirected, 'The request should end with a redirect to the settings screen.' );
		$this->assertSame( $old_hash, get_userdata( $user_id )->user_pass );
	}
}
