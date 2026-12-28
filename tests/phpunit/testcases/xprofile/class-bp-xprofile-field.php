<?php
/**
 * @group xprofile
 */
class BP_Tests_BP_XProfile_Field_TestCases extends BP_UnitTestCase {

	public function test_can_delete_save() {
		$group = self::factory()->xprofile_group->create();
		$field = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
			)
		);

		$f             = new BP_XProfile_Field( $field );
		$f->can_delete = 0;
		$f->save();

		$f2 = new BP_XProfile_Field( $field );
		$this->assertSame( 0, $f2->can_delete );
	}

	public function test_get_id_from_name_field_name_option_value_conflict() {
		$group = self::factory()->xprofile_group->create();

		// force some checkbox options for our profile field
		$_POST['checkbox_option'] = array(
			1 => 'BuddyPress',
			2 => 'WordPress',
		);

		// checkbox field
		self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
				'type'           => 'checkbox',
				'name'           => 'Interests',
			)
		);

		// textbox field with the same name as our checkbox value
		$f2 = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
				'type'           => 'textbox',
				'name'           => 'BuddyPress',
			)
		);

		$this->assertSame( $f2, xprofile_get_field_id_from_name( 'BuddyPress' ) );

		// cleanup!
		unset( $_POST['checkbox_option'] );
	}

	/**
	 * Creates a radio button field with the options Red and Green.
	 *
	 * @return int The field ID.
	 */
	protected function create_field_with_options() {
		$_POST['radio_option'] = array(
			1 => 'Red',
			2 => 'Green',
		);

		$field_id = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => self::factory()->xprofile_group->create(),
				'type'           => 'radio',
			)
		);

		unset( $_POST['radio_option'] );

		return $field_id;
	}

	/**
	 * @ticket 9377
	 */
	public function test_save_should_keep_options_when_none_are_submitted() {
		$field = new BP_XProfile_Field( $this->create_field_with_options() );
		$field->save();

		$this->assertSame( array( 'Red', 'Green' ), wp_list_pluck( $field->get_children( true ), 'name' ) );
	}

	/**
	 * @ticket 9377
	 */
	public function test_save_should_keep_options_when_the_field_moves_to_another_group() {
		$field     = new BP_XProfile_Field( $this->create_field_with_options() );
		$group_id  = self::factory()->xprofile_group->create();
		$option_id = $field->get_children( true )[0]->id;

		// Prime the cache.
		xprofile_get_field( $option_id );

		$field->group_id = $group_id;
		$field->save();

		$this->assertSame( array( 'Red', 'Green' ), wp_list_pluck( $field->get_children( true ), 'name' ) );
		$this->assertSame( $group_id, (int) xprofile_get_field( $option_id )->group_id );
	}

	/**
	 * @ticket 9377
	 */
	public function test_save_should_replace_options_with_the_submitted_ones() {
		$field = new BP_XProfile_Field( $this->create_field_with_options() );

		$_POST['radio_option'] = array( 1 => 'Blue' );
		$field->save();
		unset( $_POST['radio_option'] );

		$this->assertSame( array( 'Blue' ), wp_list_pluck( $field->get_children( true ), 'name' ) );
	}

	/**
	 * @ticket 9377
	 */
	public function test_save_should_delete_options_when_the_new_type_has_none() {
		$field_id = $this->create_field_with_options();

		xprofile_insert_field(
			array(
				'field_id'       => $field_id,
				'field_group_id' => ( new BP_XProfile_Field( $field_id ) )->group_id,
				'type'           => 'textbox',
				'name'           => 'Favorite color',
			)
		);

		$field = new BP_XProfile_Field( $field_id );

		$this->assertSame( 'textbox', $field->type );
		$this->assertSame( array(), $field->get_children( true ) );
	}

	public function test_admin_validate_zero_field_name() {

		// Mock POST global values
		$_POST['title']     = '0';
		$_POST['required']  = false;
		$_POST['fieldtype'] = 'textbox';

		// Validate the mocked POST radio button options
		$result = BP_XProfile_Field::admin_validate();

		// Assert valid
		$this->assertTrue( $result );

		// cleanup
		unset(
			$_POST['title'],
			$_POST['required'],
			$_POST['fieldtype']
		);
	}

	public function test_admin_validate_field_options() {

		// Mock POST global values
		$_POST['title']        = 'Foo';
		$_POST['required']     = false;
		$_POST['fieldtype']    = 'radio';
		$_POST['radio_option'] = array(
			1 => '0',
			2 => '1',
			3 => '4',
		);

		// Validate the mocked POST radio button options
		$result = BP_XProfile_Field::admin_validate();

		// Assert valid
		$this->assertTrue( $result );

		// cleanup
		unset(
			$_POST['title'],
			$_POST['required'],
			$_POST['fieldtype'],
			$_POST['radio_option']
		);
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/6545
	 */
	public function test_newly_created_field_should_have_field_id_property_set() {
		$field           = new BP_XProfile_Field();
		$field->group_id = 1;
		$field->name     = 'Foo';

		$new_field_id = $field->save();

		$this->assertSame( $new_field_id, $field->id );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/6638
	 */
	public function test_default_visibility_should_be_lazy_loaded() {
		global $wpdb;

		$group = self::factory()->xprofile_group->create();
		$field = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
			)
		);

		bp_xprofile_update_meta( $field, 'field', 'default_visibility', 'loggedin' );

		// Initial setup takes just one query.
		$num_queries = $wpdb->num_queries;
		$field_obj   = new BP_XProfile_Field( $field );
		++$num_queries;

		$this->assertSame( $num_queries, $wpdb->num_queries );

		// Fetching the default_visibility should cause another query.
		$this->assertSame( 'loggedin', $field_obj->default_visibility );
		++$num_queries;

		$this->assertSame( $num_queries, $wpdb->num_queries );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/6638
	 */
	public function test_allow_custom_visibility_should_be_lazy_loaded() {
		global $wpdb;

		$group = self::factory()->xprofile_group->create();
		$field = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
			)
		);

		bp_xprofile_update_meta( $field, 'field', 'allow_custom_visibility', 'disabled' );

		// Initial setup takes just one query.
		$num_queries = $wpdb->num_queries;
		$field_obj   = new BP_XProfile_Field( $field );
		++$num_queries;

		$this->assertSame( $num_queries, $wpdb->num_queries );

		// Fetching the allow_custom_visibility should cause another query.
		$this->assertSame( 'disabled', $field_obj->allow_custom_visibility );
		++$num_queries;

		$this->assertSame( $num_queries, $wpdb->num_queries );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/7073
	 */
	public function test_bad_field_id_should_not_be_cached() {
		BP_XProfile_Field::get_instance( 12345 );

		$this->assertFalse( wp_cache_get( 12345, 'bp_xprofile_fields' ) );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/7112
	 */
	public function test_update_position_should_invalidate_cache() {
		$group = self::factory()->xprofile_group->create();
		$field = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
			)
		);

		// Prime cache.
		$fetched_field   = xprofile_get_field( $field );
		$new_field_order = 12345;

		// Update field position.
		BP_XProfile_Field::update_position( $field, $new_field_order, $group );

		// Cache call should miss; fresh data should be fetched.
		$updated_fetched_field = xprofile_get_field( $field );
		$this->assertSame( $new_field_order, $updated_fetched_field->field_order );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/7351
	 */
	public function test_empty_datebox_fields_should_not_return_unix_epoch() {
		$user  = self::factory()->user->create();
		$group = self::factory()->xprofile_group->create();
		$field = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
				'type'           => 'datebox',
			)
		);

		$old_user = get_current_user_id();
		wp_set_current_user( $user );

		$value = bp_get_profile_field_data(
			array(
				'user_id' => $user,
				'field'   => $field,
			)
		);
		$this->assertEmpty( $value );

		wp_set_current_user( $old_user );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/6658
	 */
	public function test_delete_field_should_delete_default_field_metadata() {
		$group = self::factory()->xprofile_group->create();
		$field = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
			)
		);

		$field_obj = new BP_XProfile_Field( $field );
		$field_obj->delete();

		$value = bp_xprofile_get_meta( $field, 'field', 'default_visibility' );
		$this->assertEmpty( $value );
	}

	/**
	 * @link https://buddypress.trac.wordpress.org/ticket/6658
	 */
	public function test_delete_field_should_delete_custom_field_metadata() {
		$group = self::factory()->xprofile_group->create();
		$field = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
			)
		);

		bp_xprofile_update_meta( $field, 'field', 'custom', 'metadata' );

		$field_obj = new BP_XProfile_Field( $field );
		$field_obj->delete();

		$value = bp_xprofile_get_meta( $field, 'field', 'custom' );
		$this->assertEmpty( $value );
	}
}
