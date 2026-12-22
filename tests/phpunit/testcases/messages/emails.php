<?php

/**
 * @group messages
 * @group emails
 */
class BP_Tests_Messages_Emails extends BP_UnitTestCase_Emails {

	protected $tokens = array();

	public function capture_tokens( $email, $email_type ) {
		if ( 'messages-unread' === $email_type ) {
			$this->tokens = $email->get_tokens();
		}
	}

	/**
	 * @ticket 9362
	 */
	public function test_new_message_email_includes_the_message() {
		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();

		add_action( 'bp_send_email', array( $this, 'capture_tokens' ), 10, 2 );

		messages_new_message(
			array(
				'sender_id'  => $u1,
				'recipients' => array( $u2 ),
				'subject'    => 'Hello',
				'content'    => 'The quick brown fox',
			)
		);

		remove_action( 'bp_send_email', array( $this, 'capture_tokens' ), 10 );

		$this->assertSame( 'Hello', $this->tokens['usersubject'] );
		$this->assertStringContainsString( 'The quick brown fox', $this->tokens['usermessage'] );
	}
}
