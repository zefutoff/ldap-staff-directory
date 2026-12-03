<?php
/**
 * Global and standalone directory search regression tests.
 *
 * @package LDAP_Staff_Directory
 */
class GlobalSearchTest extends WP_UnitTestCase {
	private $previous_get;
	private $previous_uri;

	public function set_up() {
		parent::set_up();
		$this->previous_get = $_GET;
		$this->previous_uri = $_SERVER['REQUEST_URI'] ?? '/';
		$_GET = array();
		$_SERVER['REQUEST_URI'] = '/directory/';
		set_transient( LDAP_ED_CACHE_KEY, array(
			array( 'name' => 'Élodie Martin', 'department' => 'Informatique', 'email' => 'elodie@example.test' ),
			array( 'name' => 'Jean Martin', 'department' => 'Finances', 'email' => 'jean@example.test' ),
			array( 'name' => 'Alice Durand', 'department' => '', 'email' => 'alice@example.test' ),
			array( 'name' => 'Camille Bernard', 'department' => 'R&D + Support', 'email' => 'camille@example.test' ),
		), 3600 );
	}

	public function tear_down() {
		$_GET = $this->previous_get;
		$_SERVER['REQUEST_URI'] = $this->previous_uri;
		delete_transient( LDAP_ED_CACHE_KEY );
		parent::tear_down();
	}

	public function test_default_directory_still_lists_departments() {
		$html = do_shortcode( '[ldap_directory search="true"]' );
		$this->assertStringContainsString( 'Informatique', $html );
		$this->assertStringContainsString( 'Finances', $html );
		$this->assertStringContainsString( 'R&amp;D + Support', $html );
		$this->assertSame( 3, substr_count( $html, 'class="ldap-dept-row"' ) );
		$this->assertStringContainsString( 'name="ldap_search"', $html );
		$this->assertStringNotContainsString( 'ldap-staff-card', $html );
	}

	public function test_global_name_search_matches_across_departments() {
		$_GET['ldap_search'] = 'martin';
		$html = do_shortcode( '[ldap_directory fields="name,department"]' );
		$this->assertStringContainsString( 'Élodie Martin', $html );
		$this->assertStringContainsString( 'Jean Martin', $html );
		$this->assertStringNotContainsString( 'Alice Durand', $html );
		$this->assertStringNotContainsString( 'elodie@example.test', $html );
	}

	public function test_standalone_initially_shows_no_contacts_or_departments() {
		$html = do_shortcode( '[ldap_directory_search]' );
		$this->assertStringContainsString( 'name="ldap_search"', $html );
		$this->assertStringNotContainsString( 'ldap-staff-card', $html );
		$this->assertStringNotContainsString( 'ldap-dept-row', $html );
	}

	public function test_standalone_search_matches_accents_partial_names_and_unassigned_users() {
		$_GET['ldap_search'] = 'MART elodie';
		$this->assertStringContainsString( 'Élodie Martin', do_shortcode( '[ldap_directory_search fields="name"]' ) );
		$_GET['ldap_search'] = 'durand';
		$this->assertStringContainsString( 'Alice Durand', do_shortcode( '[ldap_directory_search fields="name"]' ) );
	}

	public function test_department_search_returns_department_and_contacts() {
		$_GET['ldap_search'] = 'informat';
		$html = do_shortcode( '[ldap_directory_search fields="name"]' );
		$this->assertStringContainsString( 'ldap-dept-row', $html );
		$this->assertStringContainsString( 'Élodie Martin', $html );
		$this->assertStringNotContainsString( 'Jean Martin', $html );
	}

	public function test_existing_department_scope_and_contact_field_search_are_preserved() {
		$_GET = array( 'ldap_search' => 'martin', 'ldap_dept' => 'Finances' );
		$html = do_shortcode( '[ldap_directory fields="name"]' );
		$this->assertStringContainsString( 'Jean Martin', $html );
		$this->assertStringNotContainsString( 'Élodie Martin', $html );
		$_GET['ldap_search'] = 'jean@example.test';
		$this->assertStringContainsString( 'Jean Martin', do_shortcode( '[ldap_directory fields="name"]' ) );
	}

	public function test_global_results_paginate() {
		$_GET = array( 'ldap_search' => 'martin', 'ldap_page' => '2' );
		$_SERVER['REQUEST_URI'] = '/directory/?ldap_search=martin&ldap_page=2';
		$html = do_shortcode( '[ldap_directory_search fields="name" per_page="1"]' );
		$this->assertSame( 1, substr_count( $html, '<article class="ldap-staff-card">' ) );
		$this->assertStringContainsString( 'ldap-pagination', $html );
		$this->assertStringContainsString( 'ldap_search=martin', $html );
		$this->assertStringContainsString( 'ldap_page=1', $html );
	}

	public function test_redirect_form_is_only_a_form() {
		$page = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish' ) );
		$_GET['ldap_search'] = 'martin';
		$html = do_shortcode( '[ldap_directory_search directory_page="' . $page . '"]' );
		$this->assertStringContainsString( 'action="' . esc_url( get_permalink( $page ) ) . '"', $html );
		$this->assertStringContainsString( 'data-ldap-live="0"', $html );
		$this->assertStringNotContainsString( 'ldap-staff-card', $html );
		$this->assertStringNotContainsString( 'ldap-dept-row', $html );
	}

	public function test_plain_permalink_search_preserves_page_id_and_resets_pagination() {
		$_SERVER['REQUEST_URI'] = '/?page_id=123&ldap_page=2&ldap_search=martin';
		$_GET = array( 'ldap_search' => 'martin', 'ldap_page' => '2' );
		$html = do_shortcode( '[ldap_directory_search]' );
		$this->assertStringContainsString( 'name="page_id" value="123"', $html );
		$this->assertStringNotContainsString( 'name="ldap_page"', $html );
	}

	public function test_department_links_encode_special_characters() {
		$html = do_shortcode( '[ldap_directory]' );
		$this->assertStringContainsString( 'ldap_dept=R%26D%20%2B%20Support', $html );
	}

	public function test_malformed_query_parameters_do_not_trigger_search() {
		$_GET = array( 'ldap_search' => array( 'martin' ), 'ldap_dept' => array( 'Finances' ), 'ldap_page' => array( 2 ) );
		$html = do_shortcode( '[ldap_directory_search]' );
		$this->assertStringNotContainsString( 'ldap-staff-card', $html );
	}

	public function test_no_results_and_disabled_search_ui() {
		$_GET['ldap_search'] = 'unknown-name';
		$this->assertStringContainsString( 'ldap-no-results', do_shortcode( '[ldap_directory_search]' ) );
		$_GET = array();
		$this->assertStringNotContainsString( 'name="ldap_search"', do_shortcode( '[ldap_directory search="false"]' ) );
	}

	public function test_multiple_forms_have_unique_input_ids() {
		$html = do_shortcode( '[ldap_directory_search][ldap_directory_search]' );
		preg_match_all( '/id="(ldap-search-[0-9]+)"/', $html, $matches );
		$this->assertCount( 2, array_unique( $matches[1] ) );
		preg_match_all( '/data-ldap-instance="([a-f0-9]+-[0-9]+)"/', $html, $instances );
		$this->assertCount( 2, array_unique( $instances[1] ) );
	}

	public function test_inline_search_states_share_live_shell_and_clear_control() {
		foreach ( array( '[ldap_directory search="true"]', '[ldap_directory_search]' ) as $shortcode ) {
			foreach ( array( '', 'martin' ) as $query ) {
				$_GET['ldap_search'] = $query;
				$html = do_shortcode( $shortcode );
				$this->assertStringContainsString( 'data-ldap-live="1"', $html );
				$this->assertStringContainsString( 'class="ldap-directory-results"', $html );
				$this->assertStringContainsString( 'type="button" class="ldap-search-clear"', $html );
				$this->assertStringNotContainsString( 'class="ldap-breadcrumb"', $html );
			}
		}
	}

	public function test_full_directory_department_query_and_clear_restore_initial_state() {
		$_GET['ldap_search'] = 'finances';
		$html = do_shortcode( '[ldap_directory search="true" fields="name"]' );
		$this->assertSame( 1, substr_count( $html, 'class="ldap-dept-row"' ) );
		$this->assertStringContainsString( 'Jean Martin', $html );
		$this->assertStringNotContainsString( 'Élodie Martin', $html );
		$_GET['ldap_search'] = '';
		$html = do_shortcode( '[ldap_directory search="true" fields="name"]' );
		$this->assertSame( 3, substr_count( $html, 'class="ldap-dept-row"' ) );
		$this->assertStringNotContainsString( 'ldap-staff-card', $html );
	}
}
