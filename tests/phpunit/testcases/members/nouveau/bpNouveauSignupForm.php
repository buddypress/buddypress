<?php

/**
 * Tests for `bp_nouveau_signup_form()`.
 *
 * @group members
 * @group nouveau
 */
class BP_Tests_Members_Nouveau_BpNouveauSignupForm extends BP_UnitTestCase {

	/**
	 * The button only contains an icon, so its name has to come from `aria-label`.
	 *
	 * @covers ::bp_nouveau_signup_form
	 */
	public function test_password_visibility_button_should_have_an_accessible_name() {
		ob_start();
		bp_nouveau_signup_form();
		$form = ob_get_clean();

		$processor = new WP_HTML_Tag_Processor( $form );

		$this->assertTrue(
			$processor->next_tag(
				array(
					'tag_name'   => 'button',
					'class_name' => 'wp-hide-pw',
				)
			),
			'The form should have a button that shows or hides the password.'
		);
		$this->assertSame( 'Hide password', $processor->get_attribute( 'aria-label' ) );
	}
}
