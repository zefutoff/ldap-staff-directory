<?php
/**
 * Shared GET search form. Preserve scalar routing parameters for plain permalinks.
 *
 * @package LDAP_Staff_Directory
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$ldap_ed_form_args = array();
parse_str( (string) wp_parse_url( $ldap_ed_form_url, PHP_URL_QUERY ), $ldap_ed_form_args );
$ldap_ed_input_id = wp_unique_id( 'ldap-search-' );
$ldap_ed_placeholder = '' === $ldap_ed_form_dept
	? __( 'Search employees or departments…', 'ldap-staff-directory' )
	: sprintf(
		/* translators: %s: department name */
		__( 'Search in %s…', 'ldap-staff-directory' ),
		$ldap_ed_form_dept
	);
?>
<form method="get" action="<?php echo esc_url( $ldap_ed_form_url ); ?>" class="ldap-search-form" role="search" data-ldap-live="<?php echo $ldap_ed_form_live ? '1' : '0'; ?>">
	<?php foreach ( $ldap_ed_form_args as $ldap_ed_key => $ldap_ed_value ) : ?>
		<?php if ( is_scalar( $ldap_ed_value ) && ! in_array( $ldap_ed_key, array( 'ldap_page', 'ldap_search', 'ldap_dept' ), true ) ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $ldap_ed_key ); ?>" value="<?php echo esc_attr( $ldap_ed_value ); ?>">
		<?php endif; ?>
	<?php endforeach; ?>
	<?php if ( '' !== $ldap_ed_form_dept ) : ?>
		<input type="hidden" name="ldap_dept" value="<?php echo esc_attr( $ldap_ed_form_dept ); ?>">
	<?php endif; ?>
	<div class="ldap-search-wrap">
		<label for="<?php echo esc_attr( $ldap_ed_input_id ); ?>" class="screen-reader-text"><?php echo esc_html( $ldap_ed_placeholder ); ?></label>
		<input type="search" id="<?php echo esc_attr( $ldap_ed_input_id ); ?>" name="ldap_search" class="ldap-search"
			placeholder="<?php echo esc_attr( $ldap_ed_placeholder ); ?>" value="<?php echo esc_attr( $ldap_ed_search_query ); ?>">
		<button type="button" class="ldap-search-clear" aria-label="<?php esc_attr_e( 'Clear search', 'ldap-staff-directory' ); ?>" hidden>
			<span aria-hidden="true">&times;</span>
		</button>
	</div>
	<button type="submit" class="ldap-btn"><?php esc_html_e( 'Search', 'ldap-staff-directory' ); ?></button>
</form>
