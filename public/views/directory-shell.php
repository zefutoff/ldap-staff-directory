<?php
/**
 * Common directory shell. Keep the form mounted while replacing result markup.
 *
 * @package LDAP_Staff_Directory
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ldap-directory-wrap<?php echo $ldap_ed_standalone ? ' ldap-search-only' : ''; ?>" data-ldap-instance="<?php echo esc_attr( $ldap_ed_instance ); ?>">
	<?php if ( ! $ldap_ed_standalone && $ldap_ed_global_search ) : ?>
		<div class="ldap-menu-header">
			<h2 class="ldap-menu-title"><?php esc_html_e( 'Staff Directory', 'ldap-staff-directory' ); ?></h2>
		</div>
	<?php endif; ?>

	<?php if ( $ldap_ed_enable_search ) : ?>
		<?php include LDAP_ED_DIR . 'public/views/search-form.php'; ?>
	<?php endif; ?>
	<p class="ldap-search-status" role="status" hidden
		data-ldap-loading="<?php esc_attr_e( 'Searching…', 'ldap-staff-directory' ); ?>"
		data-ldap-error="<?php esc_attr_e( 'Live search unavailable. Press Search or Enter to retry.', 'ldap-staff-directory' ); ?>"></p>

	<div class="ldap-directory-results" aria-live="polite">
		<?php if ( '' !== $ldap_ed_error ) : ?>
			<p class="ldap-ed-error"><?php echo esc_html( $ldap_ed_error ); ?></p>
		<?php elseif ( 'departments' === $ldap_ed_view ) : ?>
			<?php include LDAP_ED_DIR . 'public/views/department-menu.php'; ?>
		<?php elseif ( 'employees' === $ldap_ed_view ) : ?>
			<?php include LDAP_ED_DIR . 'public/views/directory.php'; ?>
		<?php endif; ?>
	</div>
</div>
