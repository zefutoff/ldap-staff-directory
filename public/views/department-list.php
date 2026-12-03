<?php
/**
 * Shared department links.
 *
 * @package LDAP_Staff_Directory
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	<p class="ldap-menu-eyebrow"><?php esc_html_e( 'Departments', 'ldap-staff-directory' ); ?></p>

	<div class="ldap-dept-menu-list">
		<?php foreach ( $ldap_ed_departments as $ldap_ed_dept_name => $ldap_ed_dept_count ) :
			$ldap_ed_dept_avatar = $this->get_initials_and_color( $ldap_ed_dept_name, true );
			$ldap_ed_dept_url    = esc_url( add_query_arg( array( 'ldap_dept' => rawurlencode( (string) $ldap_ed_dept_name ), 'ldap_page' => 1 ), $ldap_ed_form_url ) );
		?>
		<a
			href="<?php echo $ldap_ed_dept_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already passed through esc_url() above ?>"
			class="ldap-dept-row"
			data-name="<?php echo esc_attr( $ldap_ed_dept_name ); ?>"
		>
			<span
				class="ldap-dept-row-avatar"
				aria-hidden="true"
				style="--ldap-avatar-bg:<?php echo esc_attr( $ldap_ed_dept_avatar['color'] ); ?>"
			><?php echo esc_html( $ldap_ed_dept_avatar['initials'] ); ?></span>
			<span class="ldap-dept-row-info">
				<span class="ldap-dept-row-name"><?php echo esc_html( $ldap_ed_dept_name ); ?></span>
				<span class="ldap-dept-row-count">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: number of employees in this department */
						_n( '%s employee', '%s employees', $ldap_ed_dept_count, 'ldap-staff-directory' ),
						absint( $ldap_ed_dept_count )
					)
				);
				?>
				</span>
			</span>
			<?php echo $this->get_icon_svg( 'chevron-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static trusted SVG markup, no user input ?>
		</a>
		<?php endforeach; ?>
	</div>
