<?php

/**
 * @group messages
 * @group nouveau
 */
class BP_Tests_Messages_Nouveau_Ajax extends BP_UnitTestCase {

	protected $sender_id;
	protected $recipient_id;

	public function set_up() {
		parent::set_up();

		$this->sender_id    = self::factory()->user->create( array( 'display_name' => "Bob O'Brien" ) );
		$this->recipient_id = self::factory()->user->create( array( 'display_name' => 'Tom & Ann "Lee"' ) );
	}

	public function tear_down() {
		unset( $_POST['nonce'], $_POST['content'], $_POST['thread_id'] );

		parent::tear_down();
	}

	public function get_die_handler() {
		return function () {
			throw new WPDieException( 'Response sent.' );
		};
	}

	/**
	 * @ticket 9379
	 */
	public function test_names_are_sent_without_html_entities() {
		$this->assertSame( "Bob O'Brien", bp_nouveau_ajax_get_message_sender_data( $this->sender_id )['name'] );
		$this->assertSame( 'Tom & Ann "Lee"', bp_nouveau_ajax_get_message_recipients_data( $this->recipient_id )['user_name'] );
	}

	/**
	 * @ticket 9379
	 */
	public function test_sender_name_of_a_reply_is_sent_without_html_entities() {
		self::set_current_user( $this->sender_id );

		$thread_id = messages_new_message(
			array(
				'sender_id'  => $this->sender_id,
				'recipients' => array( $this->recipient_id ),
				'subject'    => 'Hello',
				'content'    => 'First message',
			)
		);

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ) );

		$_POST['nonce']     = wp_create_nonce( 'messages_send_message' );
		$_POST['content']   = 'A reply';
		$_POST['thread_id'] = $thread_id;

		ob_start();
		try {
			bp_nouveau_ajax_messages_send_reply();
		} catch ( WPDieException $e ) {
			unset( $e );
		}
		$response = json_decode( ob_get_clean(), true );

		$this->assertTrue( $response['success'] );
		$this->assertSame( "Bob O'Brien", $response['data']['messages'][0]['sender_name'] );
	}
}
