<?php
/**
 * Department menu template — root view of the [ldap_directory] shortcode,
 * rendered when no department is selected (ldap_dept absent/empty).
 *
 * Variables available from class-shortcode.php:
 *   $ldap_ed_departments   — array [ 'Department' => count ], already ordered
 *                            per the department_order setting
 *   $ldap_ed_all_count     — int, total employees across all departments
 *   $ldap_ed_enable_search — bool, show the global search input
 *
 * @package LDAP_Staff_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ldap_ed_dept_total = count( $ldap_ed_departments );
?>
<div class="ldap-directory-wrap ldap-department-menu">

	<div class="ldap-menu-header">
		<h2 class="ldap-menu-title"><?php esc_html_e( 'Staff Directory', 'ldap-staff-directory' ); ?></h2>
		<p class="ldap-menu-sub">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: number of departments, 2: total number of employees */
				_n( '%1$s department · %2$s employees', '%1$s departments · %2$s employees', $ldap_ed_dept_total, 'ldap-staff-directory' ),
				absint( $ldap_ed_dept_total ),
				absint( $ldap_ed_all_count )
			)
		);
		?>
		</p>
	</div>

	<?php if ( $ldap_ed_enable_search ) : ?>
		<?php include LDAP_ED_DIR . 'public/views/search-form.php'; ?>
	<?php endif; ?>

	<?php if ( empty( $ldap_ed_departments ) ) : ?>
		<p class="ldap-no-results"><?php esc_html_e( 'No departments found.', 'ldap-staff-directory' ); ?></p>
	<?php else : ?>

		<?php include LDAP_ED_DIR . 'public/views/department-list.php'; ?>

	<?php endif; ?>

</div><!-- /.ldap-directory-wrap -->
