<?php
/**
 * XProfile Field Controller Tests.
 *
 * @group xprofile
 */
class BP_Tests_XProfile_Fields_REST_Controller extends BP_Test_REST_Controller_Testcase {
	protected $group_id;
	protected $field_id;
	protected $controller = 'BP_XProfile_Fields_REST_Controller';
	protected $handle     = 'xprofile/fields';

	public function set_up() {
		parent::set_up();

		$this->group_id = $this->bp::factory()->xprofile_group->create();
		$this->field_id = $this->bp::factory()->xprofile_field->create( array( 'field_group_id' => $this->group_id ) );
	}

	public function test_register_routes() {
		$routes = $this->server->get_routes();

		// Main.
		$this->assertArrayHasKey( $this->endpoint_url, $routes );
		$this->assertCount( 2, $routes[ $this->endpoint_url ] );

		// Single.
		$this->assertArrayHasKey( $this->endpoint_url . '/(?P<id>[\d]+)', $routes );
		$this->assertCount( 3, $routes[ $this->endpoint_url . '/(?P<id>[\d]+)' ] );
	}

	public function test_get_items() {
		wp_set_current_user( $this->user );

		$this->bp::factory()->xprofile_field->create_many( 5, array( 'field_group_id' => $this->group_id ) );

		$request  = new WP_REST_Request( 'GET', $this->endpoint_url );
		$response = $this->server->dispatch( $request );
		$this->assertNotInstanceOf( 'WP_Error', $response );

		$this->assertSame( 200, $response->get_status() );

		$all_data = $response->get_data();
		$this->assertNotEmpty( $all_data );

		foreach ( $all_data as $data ) {
			$field = $this->endpoint->get_xprofile_field_object( $data['id'] );
			$this->check_field_data( $field, $data );
		}
	}

	public function test_public_get_items() {
		$this->bp::factory()->xprofile_field->create_many( 5, array( 'field_group_id' => $this->group_id ) );

		$request  = new WP_REST_Request( 'GET', $this->endpoint_url );
		$response = $this->server->dispatch( $request );
		$this->assertNotInstanceOf( 'WP_Error', $response );

		$this->assertSame( 200, $response->get_status() );

		$data = $response->get_data();
		$this->assertNotEmpty( $data );

		$this->check_field_data(
			$this->endpoint->get_xprofile_field_object( $data[0]['id'] ),
			$data[0]
		);
	}

	public function test_public_get_items_with_support_for_the_community_visibility() {
		toggle_component_visibility();

		$this->bp::factory()->xprofile_field->create_many( 5, array( 'field_group_id' => $this->group_id ) );

		$request  = new WP_REST_Request( 'GET', $this->endpoint_url );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_authorization_required', $response, rest_authorization_required_code() );
	}

	public function test_get_items_include_groups() {
		$g1 = $this->bp::factory()->xprofile_group->create();
		$g2 = $this->bp::factory()->xprofile_group->create();
		$this->bp::factory()->xprofile_field->create_many( 3, array( 'field_group_id' => $g1 ) );
		$this->bp::factory()->xprofile_field->create_many( 2, array( 'field_group_id' => $g2 ) );

		$request = new WP_REST_Request( 'GET', $this->endpoint_url );
		$request->set_param( 'include_groups', array( $g2 ) );
		$response = $this->server->dispatch( $request );
		$this->assertNotInstanceOf( 'WP_Error', $response );

		$this->assertSame( 200, $response->get_status() );

		$data = $response->get_data();
		$this->assertNotEmpty( $data );

		$this->check_field_data(
			$this->endpoint->get_xprofile_field_object( $data[0]['id'] ),
			$data[0]
		);

		$this->assertEmpty( wp_filter_object_list( $data, array( 'group_id' => $g1 ) ) );
		$this->assertCount( 2, wp_filter_object_list( $data, array( 'group_id' => $g2 ) ) );
	}

	public function test_get_item() {
		wp_set_current_user( $this->user );

		$field = $this->endpoint->get_xprofile_field_object( $this->field_id );
		$this->assertSame( $this->field_id, $field->id );

		$request  = new WP_REST_Request( 'GET', sprintf( $this->endpoint_url . '/%d', $field->id ) );
		$response = $this->server->dispatch( $request );
		$this->assertNotInstanceOf( 'WP_Error', $response );

		$this->assertSame( 200, $response->get_status() );

		$all_data = $response->get_data();

		$this->assertNotEmpty( $all_data );

		$this->check_field_data( $field, $all_data );
	}

	public function test_get_public_item() {
		$field = $this->endpoint->get_xprofile_field_object( $this->field_id );
		$this->assertSame( $this->field_id, $field->id );

		$request  = new WP_REST_Request( 'GET', sprintf( $this->endpoint_url . '/%d', $field->id ) );
		$response = $this->server->dispatch( $request );
		$this->assertNotInstanceOf( 'WP_Error', $response );

		$this->assertSame( 200, $response->get_status() );

		$all_data = $response->get_data();

		$this->assertNotEmpty( $all_data );

		$this->check_field_data( $field, $all_data );
	}

	public function test_get_public_item_with_support_for_the_community_visibility() {
		toggle_component_visibility();

		$field = $this->endpoint->get_xprofile_field_object( $this->field_id );
		$this->assertSame( $this->field_id, $field->id );

		$request = new WP_REST_Request( 'GET', sprintf( $this->endpoint_url . '/%d', $field->id ) );
		$request->set_param( 'context', 'view' );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_authorization_required', $response, rest_authorization_required_code() );
	}

	public function test_get_item_with_invalid_id() {
		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'GET', sprintf( $this->endpoint_url . '/%d', REST_TESTS_IMPOSSIBLY_HIGH_NUMBER ) );
		$request->set_param( 'context', 'view' );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_invalid_id', $response, 404 );
	}

	public function test_create_item() {
		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'POST', $this->endpoint_url );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/x-www-form-urlencoded' );

		$params = $this->set_field_data();
		$request->set_body_params( $params );
		$request->set_param( 'context', 'edit' );
		$response = $this->server->dispatch( $request );

		$this->check_create_field_response( $response );
	}

	public function test_rest_create_item() {
		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'POST', $this->endpoint_url );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );

		$params = $this->set_field_data();
		$request->set_body( wp_json_encode( $params ) );
		$request->set_param( 'context', 'edit' );
		$response = $this->server->dispatch( $request );

		$this->check_create_field_response( $response );
	}

	public function test_create_item_with_without_required_field() {
		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'POST', $this->endpoint_url );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );

		$params = $this->set_field_data( array( 'type' => '' ) );
		$request->set_body( wp_json_encode( $params ) );
		$request->set_param( 'context', 'edit' );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'rest_invalid_param', $response, 400 );
	}

	public function test_create_item_with_invalid_type() {
		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'POST', $this->endpoint_url );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );

		$params = $this->set_field_data( array( 'type' => 'group' ) );
		$request->set_body( wp_json_encode( $params ) );
		$request->set_param( 'context', 'edit' );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'rest_invalid_param', $response, 400 );
	}

	public function test_create_item_user_not_logged_in() {
		$request = new WP_REST_Request( 'POST', $this->endpoint_url );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );

		$params = $this->set_field_data();
		$request->set_body( wp_json_encode( $params ) );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_authorization_required', $response, rest_authorization_required_code() );
	}

	public function test_create_item_user_without_permission() {
		$u = static::factory()->user->create();

		wp_set_current_user( $u );

		$request = new WP_REST_Request( 'POST', $this->endpoint_url );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );

		$params = $this->set_field_data();
		$request->set_body( wp_json_encode( $params ) );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_authorization_required', $response, rest_authorization_required_code() );
	}

	public function test_update_item() {
		$new_name = 'Updated name';
		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'PUT', sprintf( $this->endpoint_url . '/%d', $this->field_id ) );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );

		$params = $this->set_field_data(
			array(
				'name'     => $new_name,
				'group_id' => $this->group_id,
			)
		);
		$request->set_body( wp_json_encode( $params ) );

		$response = $this->server->dispatch( $request );

		$this->assertNotInstanceOf( 'WP_Error', $response );
		$this->assertSame( 200, $response->get_status() );

		$object = $response->get_data();

		$this->assertNotEmpty( $object );

		$updated = $this->endpoint->get_xprofile_field_object( $object['id'] );

		$this->assertSame( $new_name, $updated->name );
	}

	/**
	 * @ticket 9377
	 */
	public function test_update_item_keeps_the_options() {
		$field_id = $this->bp::factory()->xprofile_field->create(
			array(
				'field_group_id' => $this->group_id,
				'type'           => 'selectbox',
			)
		);

		foreach ( array( 'Red', 'Green', 'Blue' ) as $index => $option ) {
			$this->bp::factory()->xprofile_field->create(
				array(
					'field_group_id' => $this->group_id,
					'parent_id'      => $field_id,
					'type'           => 'option',
					'name'           => $option,
					'option_order'   => $index + 1,
				)
			);
		}

		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'PUT', sprintf( $this->endpoint_url . '/%d', $field_id ) );
		$request->set_param( 'context', 'edit' );
		$request->set_param( 'name', 'Favorite color' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );

		$field = new BP_XProfile_Field( $field_id );

		$this->assertSame( 'Favorite color', $field->name );
		$this->assertSame( array( 'Red', 'Green', 'Blue' ), wp_list_pluck( $field->get_children( true ), 'name' ) );
	}

	public function test_update_item_invalid_id() {
		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'PUT', sprintf( $this->endpoint_url . '/%d', REST_TESTS_IMPOSSIBLY_HIGH_NUMBER ) );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );
		$params = $this->set_field_data( array( 'group_id' => $this->group_id ) );
		$request->set_body( wp_json_encode( $params ) );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_invalid_id', $response, 404 );
	}

	public function test_update_item_user_not_logged_in() {
		$request = new WP_REST_Request( 'PUT', sprintf( $this->endpoint_url . '/%d', $this->field_id ) );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );

		$params = $this->set_field_data( array( 'group_id' => $this->group_id ) );
		$request->set_body( wp_json_encode( $params ) );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_authorization_required', $response, rest_authorization_required_code() );
	}

	public function test_update_item_without_permission() {
		$u = static::factory()->user->create();
		wp_set_current_user( $u );

		$request = new WP_REST_Request( 'PUT', sprintf( $this->endpoint_url . '/%d', $this->field_id ) );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );
		$params = $this->set_field_data( array( 'group_id' => $this->group_id ) );
		$request->set_body( wp_json_encode( $params ) );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_authorization_required', $response, rest_authorization_required_code() );
	}

	public function test_delete_item() {
		wp_set_current_user( $this->user );

		$field = $this->endpoint->get_xprofile_field_object( $this->field_id );

		$request = new WP_REST_Request( 'DELETE', sprintf( $this->endpoint_url . '/%d', $field->id ) );
		$request->set_param( 'context', 'edit' );
		$response = $this->server->dispatch( $request );
		$this->assertNotInstanceOf( 'WP_Error', $response );

		$this->assertSame( 200, $response->get_status() );

		$all_data = $response->get_data();
		$this->assertNotEmpty( $all_data );

		$this->check_field_data( $field, $all_data['previous'] );
	}

	public function test_delete_item_invalid_id() {
		wp_set_current_user( $this->user );

		$request = new WP_REST_Request( 'DELETE', sprintf( $this->endpoint_url . '/%d', REST_TESTS_IMPOSSIBLY_HIGH_NUMBER ) );
		$request->set_param( 'context', 'edit' );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_invalid_id', $response, 404 );
	}

	public function test_delete_item_user_not_logged_in() {
		$request = new WP_REST_Request( 'DELETE', sprintf( $this->endpoint_url . '/%d', $this->field_id ) );
		$request->set_param( 'context', 'edit' );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_authorization_required', $response, rest_authorization_required_code() );
	}

	public function test_delete_item_without_permission() {
		$u = static::factory()->user->create();
		wp_set_current_user( $u );

		$request = new WP_REST_Request( 'DELETE', sprintf( $this->endpoint_url . '/%d', $this->field_id ) );
		$request->set_param( 'context', 'edit' );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'bp_rest_authorization_required', $response, rest_authorization_required_code() );
	}

	public function test_prepare_item() {
		wp_set_current_user( $this->user );

		$field = $this->endpoint->get_xprofile_field_object( $this->field_id );

		$request = new WP_REST_Request( 'GET', sprintf( $this->endpoint_url . '/%d', $field->id ) );
		$request->set_param( 'context', 'view' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );

		$all_data = $response->get_data();

		$this->assertNotEmpty( $all_data );

		$this->check_field_data( $field, $all_data );
	}

	public function test_additional_fields() {
		$registered_fields = $GLOBALS['wp_rest_additional_fields'];

		bp_rest_register_field(
			'xprofile',
			'foo_field_key',
			array(
				'get_callback'    => array( $this, 'get_additional_field' ),
				'update_callback' => array( $this, 'update_additional_field' ),
				'schema'          => array(
					'description' => 'xProfile Field Meta Field',
					'type'        => 'string',
					'context'     => array( 'view', 'edit' ),
				),
			),
			'field'
		);

		wp_set_current_user( $this->user );
		$expected = 'bar_field_value';

		// POST
		$request = new WP_REST_Request( 'POST', $this->endpoint_url );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );
		$params = $this->set_field_data( array( 'foo_field_key' => $expected ) );
		$request->set_body( wp_json_encode( $params ) );
		$response = $this->server->dispatch( $request );

		$create_data = $response->get_data();
		$this->assertSame( $expected, $create_data['foo_field_key'] );

		// GET
		$request = new WP_REST_Request( 'GET', sprintf( $this->endpoint_url . '/%d', $create_data['id'] ) );
		$request->set_param( 'context', 'view' );
		$response = $this->server->dispatch( $request );

		$get_data = $response->get_data();
		$this->assertSame( $expected, $get_data['foo_field_key'] );

		$GLOBALS['wp_rest_additional_fields'] = $registered_fields;
	}

	public function test_update_additional_fields() {
		$registered_fields = $GLOBALS['wp_rest_additional_fields'];

		bp_rest_register_field(
			'xprofile',
			'bar_field_key',
			array(
				'get_callback'    => array( $this, 'get_additional_field' ),
				'update_callback' => array( $this, 'update_additional_field' ),
				'schema'          => array(
					'description' => 'xProfile Group Meta Field',
					'type'        => 'string',
					'context'     => array( 'view', 'edit' ),
				),
			),
			'field'
		);

		wp_set_current_user( $this->user );

		$expected = 'foo_field_value';

		// PUT
		$request = new WP_REST_Request( 'PUT', sprintf( $this->endpoint_url . '/%d', $this->field_id ) );
		$request->set_param( 'context', 'edit' );
		$request->add_header( 'content-type', 'application/json' );
		$params = $this->set_field_data(
			array(
				'name'          => $this->endpoint->get_xprofile_field_object( $this->field_id )->name,
				'group_id'      => $this->group_id,
				'bar_field_key' => $expected,
			)
		);
		$request->set_body( wp_json_encode( $params ) );
		$response = $this->server->dispatch( $request );

		$update_data = $response->get_data();
		$this->assertSame( $expected, $update_data['bar_field_key'] );

		$GLOBALS['wp_rest_additional_fields'] = $registered_fields;
	}

	public function update_additional_field( $value, $data, $attribute ) {
		return bp_xprofile_update_meta( $data->id, 'field', '_' . $attribute, $value );
	}

	public function get_additional_field( $data, $attribute ) {
		return bp_xprofile_get_meta( $data['id'], 'field', '_' . $attribute );
	}

	protected function check_create_field_response( $response ) {
		$this->assertNotInstanceOf( 'WP_Error', $response );
		$response = rest_ensure_response( $response );

		$this->assertSame( 200, $response->get_status() );

		$data = $response->get_data();

		$this->assertNotEmpty( $data );

		$field = $this->endpoint->get_xprofile_field_object( $data['id'] );
		$this->check_field_data( $field, $data, 'edit' );
	}

	protected function set_field_data( $args = array() ) {
		return wp_parse_args(
			$args,
			array(
				'type'     => 'checkbox',
				'name'     => 'Test Field Name',
				'group_id' => $this->group_id,
			)
		);
	}

	protected function check_field_data( $field, $data, $context = 'view' ) {
		$this->assertSame( $field->id, $data['id'] );
		$this->assertSame( $field->group_id, $data['group_id'] );
		$this->assertSame( $field->parent_id, $data['parent_id'] );
		$this->assertSame( $field->type, $data['type'] );
		$this->assertSame( $field->name, $data['name'] );

		if ( 'view' === $context ) {
			$this->assertSame( $field->description, $data['description']['rendered'] );
		} else {
			$this->assertSame( $field->description, $data['description']['raw'] );
		}

		$this->assertSame( (bool) $field->is_required, $data['is_required'] );
		$this->assertSame( (bool) $field->can_delete, $data['can_delete'] );
		$this->assertSame( $field->field_order, $data['field_order'] );
		$this->assertSame( $field->option_order, $data['option_order'] );
		$this->assertSame( strtoupper( $field->order_by ), $data['order_by'] );
		$this->assertSame( (bool) $field->is_default_option, $data['is_default_option'] );

		if ( ! empty( $data['visibility_level'] ) ) {
			$this->assertSame( $field->visibility_level, $data['visibility_level'] );
		}
	}

	public function test_get_item_schema() {
		$request    = new WP_REST_Request( 'OPTIONS', sprintf( $this->endpoint_url . '/%d', $this->field_id ) );
		$response   = $this->server->dispatch( $request );
		$data       = $response->get_data();
		$properties = $data['schema']['properties'];

		$this->assertCount( 15, $properties );
		$this->assertArrayHasKey( 'id', $properties );
		$this->assertArrayHasKey( 'group_id', $properties );
		$this->assertArrayHasKey( 'parent_id', $properties );
		$this->assertArrayHasKey( 'type', $properties );
		$this->assertArrayHasKey( 'name', $properties );
		$this->assertArrayHasKey( 'description', $properties );
		$this->assertArrayHasKey( 'is_required', $properties );
		$this->assertArrayHasKey( 'can_delete', $properties );
		$this->assertArrayHasKey( 'field_order', $properties );
		$this->assertArrayHasKey( 'option_order', $properties );
		$this->assertArrayHasKey( 'order_by', $properties );
		$this->assertArrayHasKey( 'options', $properties );
		$this->assertArrayHasKey( 'is_default_option', $properties );
		$this->assertArrayHasKey( 'visibility_level', $properties );
		$this->assertArrayHasKey( 'data', $properties );
	}

	public function test_context_param() {
		wp_set_current_user( $this->user );

		$request  = new WP_REST_Request( 'OPTIONS', $this->endpoint_url );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );

		$data         = $response->get_data();
		$context_args = $data['endpoints'][0]['args']['context'];

		$this->assertSame( 'view', $context_args['default'] );
		$this->assertSame( array( 'view', 'edit' ), $context_args['enum'] );

		$field_id = $this->bp::factory()->xprofile_field->create(
			array(
				'field_group_id' => $this->group_id,
				'description'    => 'Field description',
			)
		);

		foreach ( array( null, 'view', 'edit' ) as $context ) {
			$request = new WP_REST_Request( 'GET', $this->endpoint_url );
			$request->set_param( 'profile_group_id', $this->group_id );
			if ( null !== $context ) {
				$request->set_param( 'context', $context );
			}

			$response = $this->server->dispatch( $request );

			$this->assertSame( 200, $response->get_status() );

			$fields = wp_list_filter( $response->get_data(), array( 'id' => $field_id ) );
			$this->assertCount( 1, $fields );

			$data = reset( $fields );
			$this->assertArrayHasKey( 'rendered', $data['description'] );

			if ( 'edit' === $context ) {
				$this->assertSame( 'Field description', $data['description']['raw'] );
			} else {
				$this->assertArrayNotHasKey( 'raw', $data['description'] );
			}
		}

		$request = new WP_REST_Request( 'GET', $this->endpoint_url );
		$request->set_param( 'context', 'invalid' );
		$response = $this->server->dispatch( $request );

		$this->assertErrorResponse( 'rest_invalid_param', $response, 400 );
	}
}
