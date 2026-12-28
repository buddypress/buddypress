<?php
/**
 * Tests for non-string values in the signup request.
 *
 * @package BuddyPress
 * @subpackage MembersTests
 */

/**
 * Tests that the signup screen handler ignores non-string request values.
 *
 * @group members
 * @group signup
 * @see https://buddypress.trac.wordpress.org/ticket/9380
 */
class BP_Tests_Members_Signup_Request_Input extends BP_UnitTestCase {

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
	 * @var string|null
	 */
	private $request_method;

	/**
	 * Initial output-buffer level.
	 *
	 * @var int
	 */
	private $buffer_level;

	/**
	 * Save the request state.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		$this->post           = $_POST;
		$this->request        = $_REQUEST;
		$this->request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : null;
		$this->buffer_level   = ob_get_level();

		// Allow signups and do not try to render a template while testing the handler.
		add_filter( 'bp_get_signup_allowed', '__return_true' );
		add_filter( 'bp_located_template', '__return_empty_string' );
	}

	/**
	 * Restore the request state.
	 *
	 * @return void
	 */
	public function tear_down() {
		while ( ob_get_level() > $this->buffer_level ) {
			ob_end_clean();
		}

		remove_filter( 'bp_get_signup_allowed', '__return_true' );
		remove_filter( 'bp_located_template', '__return_empty_string' );

		$_POST    = $this->post;
		$_REQUEST = $this->request;

		if ( null === $this->request_method ) {
			unset( $_SERVER['REQUEST_METHOD'] );
		} else {
			$_SERVER['REQUEST_METHOD'] = $this->request_method;
		}

		parent::tear_down();
	}

	/**
	 * Submit the signup form and return the signup state.
	 *
	 * @param array $post Values to add to the POST data.
	 * @return object The BuddyPress signup object.
	 */
	private function submit_signup( array $post ) {
		$bp = buddypress();

		$bp->signup         = new stdClass();
		$bp->signup->errors = array();

		$this->go_to( bp_get_signup_page() );

		$_POST = array_merge(
			array(
				'signup_submit'            => 'Complete Sign Up',
				'_wpnonce'                 => wp_create_nonce( 'bp_new_signup' ),
				'signup_username'          => 'signupinput',
				'signup_email'             => 'signupinput@example.com',
				'signup_password'          => 'Xy9!longpassABC',
				'signup_password_confirm'  => 'Xy9!longpassABC',
				'signup_profile_field_ids' => (string) $this->get_signup_field_id(),
			),
			$post
		);

		$_REQUEST                  = $_POST;
		$_SERVER['REQUEST_METHOD'] = 'POST';

		ob_start();
		bp_core_screen_signup();
		ob_end_clean();

		return $bp->signup;
	}

	/**
	 * Get the ID of a profile field that is part of the signup form.
	 *
	 * @return int
	 */
	private function get_signup_field_id() {
		$field_ids = bp_xprofile_get_signup_field_ids();

		return (int) reset( $field_ids );
	}

	/**
	 * A nested array in a profile field must not cause a fatal error.
	 *
	 * @return void
	 */
	public function test_signup_ignores_nested_array_in_profile_field() {
		$field_key = 'field_' . $this->get_signup_field_id();
		$signup    = $this->submit_signup(
			array(
				$field_key => array( array( 'nested' ) ),
			)
		);

		$this->assertSame( array(), $_POST[ $field_key ] );
		$this->assertArrayHasKey( $field_key, $signup->errors );
	}

	/**
	 * Nested values are dropped and the string values of a profile field array are kept and trimmed.
	 *
	 * @return void
	 */
	public function test_signup_keeps_trimmed_strings_in_profile_field_array() {
		$field_key = 'field_' . $this->get_signup_field_id();

		$this->submit_signup(
			array(
				$field_key => array( ' one ', array( 'nested' ), "two\n" ),
			)
		);

		$this->assertSame( array( 0 => 'one', 2 => 'two' ), $_POST[ $field_key ] );
	}

	/**
	 * A string profile field is still trimmed.
	 *
	 * @return void
	 */
	public function test_signup_trims_string_profile_field() {
		$field_key = 'field_' . $this->get_signup_field_id();

		$this->submit_signup(
			array(
				$field_key => '  Jane Doe  ',
			)
		);

		$this->assertSame( 'Jane Doe', $_POST[ $field_key ] );
	}

	/**
	 * An array as username is reported as a missing username.
	 *
	 * @return void
	 */
	public function test_signup_treats_array_username_as_missing() {
		$signup = $this->submit_signup(
			array(
				'signup_username' => array( 'signupinput' ),
			)
		);

		$this->assertSame( '', $_POST['signup_username'] );
		$this->assertArrayHasKey( 'signup_username', $signup->errors );
	}

	/**
	 * An array as email is reported as a missing email.
	 *
	 * @return void
	 */
	public function test_signup_treats_array_email_as_missing() {
		$signup = $this->submit_signup(
			array(
				'signup_email' => array( 'signupinput@example.com' ),
			)
		);

		$this->assertSame( '', $_POST['signup_email'] );
		$this->assertArrayHasKey( 'signup_email', $signup->errors );
	}
}
