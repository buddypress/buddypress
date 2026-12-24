<?php

/**
 * Tests for the Delete Account template of BP Nouveau.
 *
 * @group settings
 * @group nouveau
 */
class BP_Tests_Settings_Nouveau_DeleteAccountTemplate extends BP_UnitTestCase {

	public function test_checkbox_should_be_associated_with_its_label() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );
		$this->go_to( bp_members_get_user_url( $user_id ) );

		ob_start();
		bp_get_template_part( 'members/single/settings/delete-account' );
		$template = ob_get_clean();

		$processor = new WP_HTML_Tag_Processor( $template );

		$this->assertTrue( $processor->next_tag( 'label' ), 'The template should have a label.' );
		$this->assertSame( 'delete-account-understand', $processor->get_attribute( 'for' ) );
		$this->assertNull( $processor->get_attribute( 'id' ), 'The label should not use the ID of the checkbox.' );

		$this->assertTrue( $processor->next_tag( 'input' ), 'The template should have a checkbox.' );
		$this->assertSame( 'checkbox', $processor->get_attribute( 'type' ) );
		$this->assertSame( 'delete-account-understand', $processor->get_attribute( 'id' ) );
	}
}
