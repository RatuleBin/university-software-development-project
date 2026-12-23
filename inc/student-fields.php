<?php
/**
 * Bangladesh-specific student details: reference lists (divisions, districts,
 * education boards), the extended field definitions and their sanitizers.
 *
 * Every extended field is declared once in cse_student_extra_fields(); the
 * meta box, the save handler, the demo importer and the profile all read it.
 *
 * @package CSE_Dept_SMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 64 districts of Bangladesh grouped by their 8 divisions.
 *
 * @return array<string,string[]>
 */
function cse_bd_divisions() {
	return array(
		'Barishal'   => array( 'Barguna', 'Barishal', 'Bhola', 'Jhalokathi', 'Patuakhali', 'Pirojpur' ),
		'Chattogram' => array( 'Bandarban', 'Brahmanbaria', 'Chandpur', 'Chattogram', "Cox's Bazar", 'Cumilla', 'Feni', 'Khagrachhari', 'Lakshmipur', 'Noakhali', 'Rangamati' ),
		'Dhaka'      => array( 'Dhaka', 'Faridpur', 'Gazipur', 'Gopalganj', 'Kishoreganj', 'Madaripur', 'Manikganj', 'Munshiganj', 'Narayanganj', 'Narsingdi', 'Rajbari', 'Shariatpur', 'Tangail' ),
		'Khulna'     => array( 'Bagerhat', 'Chuadanga', 'Jashore', 'Jhenaidah', 'Khulna', 'Kushtia', 'Magura', 'Meherpur', 'Narail', 'Satkhira' ),
		'Mymensingh' => array( 'Jamalpur', 'Mymensingh', 'Netrokona', 'Sherpur' ),
		'Rajshahi'   => array( 'Bogura', 'Chapainawabganj', 'Joypurhat', 'Naogaon', 'Natore', 'Pabna', 'Rajshahi', 'Sirajganj' ),
		'Rangpur'    => array( 'Dinajpur', 'Gaibandha', 'Kurigram', 'Lalmonirhat', 'Nilphamari', 'Panchagarh', 'Rangpur', 'Thakurgaon' ),
		'Sylhet'     => array( 'Habiganj', 'Moulvibazar', 'Sunamganj', 'Sylhet' ),
	);
}

/**
 * Division a district belongs to.
 *
 * @param string $district District name.
 * @return string Empty string when the district is unknown.
 */
function cse_bd_division_of( $district ) {
	foreach ( cse_bd_divisions() as $division => $districts ) {
		if ( in_array( $district, $districts, true ) ) {
			return $division;
		}
	}
	return '';
}

/**
 * Education boards that issue SSC and HSC (or equivalent) certificates.
 *
 * @return string[]
 */
function cse_bd_education_boards() {
	return array(
		'Barishal',
		'Chattogram',
		'Cumilla',
		'Dhaka',
		'Dinajpur',
		'Jashore',
		'Mymensingh',
		'Rajshahi',
		'Sylhet',
		'Madrasah',
		'Technical',
		'O/A Level',
	);
}

/**
 * Blood groups.
 *
 * @return string[]
 */
function cse_blood_groups() {
	return array( 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-' );
}

/**
 * Guardian relations.
 *
 * @return string[]
 */
function cse_guardian_relations() {
	return array( 'Father', 'Mother', 'Brother', 'Sister', 'Uncle', 'Aunt', 'Grandparent', 'Spouse', 'Other' );
}

/**
 * Extended student fields, keyed by short name (stored as `_cse_{name}`).
 *
 * `type` drives sanitizing: text, choice, year or gpa.
 *
 * @return array<string,array{type:string,choices?:string[]}>
 */
function cse_student_extra_fields() {
	$boards = cse_bd_education_boards();

	return array(
		'name_bn'           => array( 'type' => 'text' ),
		'father_name'       => array( 'type' => 'text' ),
		'mother_name'       => array( 'type' => 'text' ),
		'nationality'       => array( 'type' => 'text' ),
		'blood_group'       => array( 'type' => 'choice', 'choices' => cse_blood_groups() ),
		'guardian_relation' => array( 'type' => 'choice', 'choices' => cse_guardian_relations() ),
		'permanent_address' => array( 'type' => 'text' ),
		'district'          => array( 'type' => 'choice', 'choices' => array_merge( ...array_values( cse_bd_divisions() ) ) ),
		'ssc_board'         => array( 'type' => 'choice', 'choices' => $boards ),
		'ssc_year'          => array( 'type' => 'year' ),
		'ssc_gpa'           => array( 'type' => 'gpa' ),
		'hsc_board'         => array( 'type' => 'choice', 'choices' => $boards ),
		'hsc_year'          => array( 'type' => 'year' ),
		'hsc_gpa'           => array( 'type' => 'gpa' ),
	);
}

/**
 * Sanitize one extended field.
 *
 * @param string $name  Field key from cse_student_extra_fields().
 * @param mixed  $value Raw (already unslashed) value.
 * @return string Clean value, or an empty string when it is not valid.
 */
function cse_sanitize_student_field( $name, $value ) {
	$fields = cse_student_extra_fields();
	if ( ! isset( $fields[ $name ] ) || is_array( $value ) ) {
		return '';
	}

	$value = trim( sanitize_text_field( (string) $value ) );
	if ( '' === $value ) {
		return '';
	}

	switch ( $fields[ $name ]['type'] ) {
		case 'choice':
			return in_array( $value, $fields[ $name ]['choices'], true ) ? $value : '';
		case 'year':
			$year = absint( $value );
			return ( $year >= 1950 && $year <= (int) current_datetime()->format( 'Y' ) + 1 ) ? (string) $year : '';
		case 'gpa':
			// SSC and HSC results are published on a 5.00 scale.
			$gpa = is_numeric( $value ) ? (float) $value : 0;
			return ( $gpa > 0 && $gpa <= 5 ) ? number_format( $gpa, 2, '.', '' ) : '';
	}

	return $value;
}

/**
 * Format a Bangladeshi mobile number as `+880 1XXX-XXXXXX`.
 *
 * Accepts the common ways it is typed (01711000000, +8801711-000000,
 * 8801711 000000, Bangla digits). Anything else, such as a landline or a
 * guardian abroad, is returned as entered.
 *
 * @param string $phone Phone number.
 * @return string
 */
function cse_format_bd_phone( $phone ) {
	$phone  = trim( (string) $phone );
	$latin  = strtr( $phone, array( '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9' ) );
	$digits = preg_replace( '/[\s().+-]+/', '', $latin );

	if ( preg_match( '/^(?:00880|880|0)?(1[3-9]\d{2})(\d{6})$/', $digits, $parts ) ) {
		return '+880 ' . $parts[1] . '-' . $parts[2];
	}

	return $phone;
}

/**
 * Find another student that already uses a roll number.
 *
 * Trashed students keep their roll reserved so a restore cannot create a
 * duplicate.
 *
 * @param string $roll_no    Roll number.
 * @param int    $exclude_id Student being saved.
 * @return int Student post ID, 0 when the roll number is free.
 */
function cse_find_student_by_roll( $roll_no, $exclude_id = 0 ) {
	if ( '' === trim( (string) $roll_no ) ) {
		return 0;
	}

	$ids = get_posts(
		array(
			'post_type'      => 'cse_student',
			'post_status'    => array( 'publish', 'pending', 'draft', 'future', 'private', 'trash' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'post__not_in'   => array( absint( $exclude_id ) ),
			'meta_key'       => '_cse_roll_no',
			'meta_value'     => $roll_no,
		)
	);

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Whether a record came from the bundled demo dataset.
 *
 * Demo e-mail addresses use the reserved `.example` domain, which a real
 * student can never have.
 *
 * @param string $email Student e-mail.
 * @return bool
 */
function cse_is_sample_email( $email ) {
	return 1 === preg_match( '/@students\.example$/', (string) $email );
}
