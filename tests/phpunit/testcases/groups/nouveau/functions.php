<?php

/**
 * @group groups
 * @group nouveau
 */
class BP_Tests_Groups_Nouveau_Functions extends BP_UnitTestCase {

	/**
	 * @ticket 9379
	 */
	public function test_name_of_a_potential_invite_is_sent_without_html_entities() {
		$user_id = self::factory()->user->create( array( 'display_name' => 'Tom & Ann' ) );

		$this->assertSame( 'Tom & Ann', bp_nouveau_prepare_group_potential_invites_for_js( get_userdata( $user_id ) )['name'] );
	}
}
