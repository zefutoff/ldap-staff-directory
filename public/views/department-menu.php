<?php
/**
 * Department menu template — root view of the [ldap_directory] shortcode,
 * rendered when no department is selected (ldap_dept absent/empty).
 *
 * Variables available from class-shortcode.php:
 *   $ldap_ed_departments   — array [ 'Department' => count ], already ordered
 *                            per the department_order setting
 *   $ldap_ed_all_count     — int, total employees across all departments
 *
 * @package LDAP_Staff_Directory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ldap_ed_dept_total = count( $ldap_ed_departments );
?>
<div class="ldap-department-menu">

	<div class="ldap-menu-header">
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

	<?php if ( empty( $ldap_ed_departments ) ) : ?>
		<p class="ldap-no-results"><?php esc_html_e( 'No departments found.', 'ldap-staff-directory' ); ?></p>
	<?php else : ?>

		<?php include LDAP_ED_DIR . 'public/views/department-list.php'; ?>

	<?php endif; ?>

</div><!-- /.ldap-department-menu -->
