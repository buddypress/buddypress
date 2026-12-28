<?php
/**
 * Tests for non-string values in the Messages request.
 *
 * @package BuddyPress
 * @subpackage MessagesTests
 */

/**
 * Tests that the Compose screen and handler ignore non-string request values.
 *
 * @group messages
 * @see https://buddypress.trac.wordpress.org/ticket/9382
 */
class BP_Tests_Messages_Request_Input extends BP_UnitTestCase {

	/**
	 * Original GET data.
	 *
	 * @var array
	 */
	private $get;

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
	 * Original cookie data.
	 *
	 * @var array
	 */
	private $cookie;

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

		$this->get            = $_GET;
		$this->post           = $_POST;
		$this->request        = $_REQUEST;
		$this->cookie         = $_COOKIE;
		$this->request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : null;
		$this->buffer_level   = ob_get_level();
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

		$_GET     = $this->get;
		$_POST    = $this->post;
		$_REQUEST = $this->request;
		$_COOKIE  = $this->cookie;

		if ( null === $this->request_method ) {
			unset( $_SERVER['REQUEST_METHOD'] );
		} else {
			$_SERVER['REQUEST_METHOD'] = $this->request_method;
		}

		parent::tear_down();
	}

	/**
	 * Post the Compose form and tell if the handler redirected.
	 *
	 * @param int   $user_id ID of the user who sends the message.
	 * @param array $post    Values to add to the POST data.
	 * @return bool Whether the handler redirected at the end.
	 */
	private function post_compose_form( $user_id, array $post ) {
		$this->set_current_user( $user_id );

		$compose_url = wp_specialchars_decode(
			bp_loggedin_user_url( bp_members_get_path_chunks( array( bp_get_messages_slug(), 'compose' ) ) )
		);

		$this->go_to( $compose_url );

		$_POST = array_merge(
			array(
				'_wpnonce' => wp_create_nonce( 'messages_send_message' ),
				'subject'  => 'Request input',
				'content'  => 'Request input content',
			),
			$post
		);

		$_REQUEST                  = $_POST;
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$redirected = false;
		$catch      = static function ( $url ) {
			throw new Exception( 'redirected' );
		};

		add_filter( 'wp_redirect', $catch );

		try {
			bp_messages_action_create_message();
		} catch ( Exception $e ) {
			$redirected = true;
		}

		remove_filter( 'wp_redirect', $catch );

		return $redirected;
	}

	/**
	 * Recipients sent as an array in the URL are ignored.
	 *
	 * @return void
	 */
	public function test_recipient_usernames_ignore_array_in_url() {
		$_GET['r'] = array( 'admin' );

		$this->assertSame( '', bp_get_message_get_recipient_usernames() );
	}

	/**
	 * Recipients sent in the cookie as an array are ignored.
	 *
	 * @return void
	 */
	public function test_recipient_usernames_ignore_array_in_cookie() {
		$_COOKIE['bp_messages_send_to'] = array( 'admin' );

		$this->assertSame( '', bp_get_message_get_recipient_usernames() );
	}

	/**
	 * Recipients sent as a string in the URL are still used.
	 *
	 * @return void
	 */
	public function test_recipient_usernames_use_string_in_url() {
		$_GET['r'] = 'admin';

		$this->assertSame( 'admin', bp_get_message_get_recipient_usernames() );
	}

	/**
	 * The recipient tabs do not cause a fatal error when the recipients are an array.
	 *
	 * @return void
	 */
	public function test_recipient_tabs_ignore_array_in_url() {
		$_GET['r'] = array( 'admin' );

		ob_start();
		bp_message_get_recipient_tabs();
		$output = ob_get_clean();

		$this->assertSame( '', trim( $output ) );
	}

	/**
	 * The recipient box default value ignores an array in the URL or in the cookie.
	 *
	 * @return void
	 */
	public function test_username_value_ignores_array_in_url_and_cookie() {
		$_GET['r'] = array( 'admin' );

		$this->assertNull( bp_get_messages_username_value() );

		unset( $_GET['r'] );
		$_COOKIE['bp_messages_send_to'] = array( 'admin' );

		$this->assertNull( bp_get_messages_username_value() );
	}

	/**
	 * The recipient box default value still uses a string in the URL.
	 *
	 * @return void
	 */
	public function test_username_value_uses_string_in_url() {
		$_GET['r'] = 'admin';

		$this->assertSame( 'admin', bp_get_messages_username_value() );
	}

	/**
	 * An array in the autocomplete field is ignored and the typed recipient receives the message.
	 *
	 * @return void
	 */
	public function test_compose_ignores_array_in_send_to_input() {
		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create( array( 'user_login' => 'recipientone' ) );

		$redirected = $this->post_compose_form(
			$sender,
			array(
				'send_to_usernames' => 'recipientone',
				'send-to-input'     => array( 'someone' ),
			)
		);

		$this->assertTrue( $redirected );
		$this->assertSame( 1, (int) messages_get_unread_count( $recipient ) );
	}

	/**
	 * A string in the autocomplete field is still used, next to the typed recipient.
	 *
	 * @return void
	 */
	public function test_compose_uses_string_in_send_to_input() {
		$sender      = self::factory()->user->create();
		$recipient_1 = self::factory()->user->create( array( 'user_login' => 'recipientone' ) );
		$recipient_2 = self::factory()->user->create( array( 'user_login' => 'recipienttwo' ) );

		$redirected = $this->post_compose_form(
			$sender,
			array(
				'send_to_usernames' => 'recipientone',
				'send-to-input'     => 'recipienttwo',
			)
		);

		$this->assertTrue( $redirected );
		$this->assertSame( 1, (int) messages_get_unread_count( $recipient_1 ) );
		$this->assertSame( 1, (int) messages_get_unread_count( $recipient_2 ) );
	}

	/**
	 * Required values sent as arrays are treated as missing and no message is sent.
	 *
	 * @dataProvider required_value_provider
	 *
	 * @param string $key The name of the required field.
	 * @return void
	 */
	public function test_compose_treats_array_in_required_field_as_missing( $key ) {
		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create( array( 'user_login' => 'recipientone' ) );

		$redirected = $this->post_compose_form(
			$sender,
			array(
				'send_to_usernames' => 'recipientone',
				$key                => array( 'value' ),
			)
		);

		$this->assertTrue( $redirected );
		$this->assertSame( 0, (int) messages_get_unread_count( $recipient ) );
	}

	/**
	 * Data provider for test_compose_treats_array_in_required_field_as_missing().
	 *
	 * @return array[]
	 */
	public function required_value_provider() {
		return array(
			'recipients' => array( 'send_to_usernames' ),
			'subject'    => array( 'subject' ),
			'content'    => array( 'content' ),
		);
	}
}
