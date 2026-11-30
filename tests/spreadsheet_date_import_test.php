<?php
/**
 * Regression test for date-formatted Excel cells during import.
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

require dirname( __DIR__ ) . '/vendor/autoload.php';

function __( $text, $domain = null ) {
	return $text;
}

function sanitize_text_field( $text ) {
	return trim( (string) $text );
}

function wp_parse_args( $args, $defaults = [] ) {
	return array_merge( $defaults, $args );
}

function get_current_user_id() {
	return 1;
}

function get_transient( $key ) {
	global $roxytable_test_import_data;
	return $roxytable_test_import_data;
}

require dirname( __DIR__ ) . '/includes/admin/class-import-handler.php';

$failures = 0;
function assert_test( $description, $condition, $info = '' ) {
	global $failures;
	if ( $condition ) {
		echo "PASSED: {$description}\n";
	} else {
		$failures++;
		echo "FAILED: {$description} {$info}\n";
	}
}

$file_path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'roxytable-date-' . uniqid() . '.xlsx';
$csv_path  = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'roxytable-date-' . uniqid() . '.csv';
$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setCellValue( 'A1', 'Date' );
$sheet->setCellValue( 'B1', 'Number' );
$sheet->setCellValue( 'A2', 45607 );
$sheet->getStyle( 'A2' )->getNumberFormat()->setFormatCode( 'dd/mm/yyyy' );
$sheet->setCellValue( 'B2', 45607 );
$sheet->setCellValue( 'A3', 46337 );
$sheet->getStyle( 'A3' )->getNumberFormat()->setFormatCode( 'dd/mm/yyyy' );
$sheet->setCellValue( 'B3', 46337 );
( new \PhpOffice\PhpSpreadsheet\Writer\Xlsx( $spreadsheet ) )->save( $file_path );
$spreadsheet->disconnectWorksheets();
unset( $spreadsheet );

$roxytable_test_import_data = [ 'file_path' => $file_path ];
$preview = \RoxyTable\Includes\Admin\Import_Handler::get_preview( 0 );
$full_data = \RoxyTable\Includes\Admin\Import_Handler::get_full_data( 0, [
	'remove_empty_rows' => false,
	'remove_empty_cols' => false,
] );
$roxytable_test_import_data = [ 'file_path' => $csv_path ];
file_put_contents( $csv_path, "Date,Number\r\n31/12/2024,123\r\n" );
$csv_data = \RoxyTable\Includes\Admin\Import_Handler::get_full_data( 0, [
	'remove_empty_rows' => false,
	'remove_empty_cols' => false,
] );

assert_test(
	'preview renders Excel date serials using the cell date format',
	is_array( $preview ) && '11/11/2024' === $preview['rows'][0][0] && '45607' === $preview['rows'][0][1],
	var_export( $preview, true )
);
assert_test(
	'import stores Excel date serials as formatted dates and leaves ordinary numbers unchanged',
	is_array( $full_data ) &&
	'11/11/2024' === $full_data['rows'][0][0] &&
	'45607' === $full_data['rows'][0][1] &&
	'11/11/2026' === $full_data['rows'][1][0] &&
	'46337' === $full_data['rows'][1][1],
	var_export( $full_data, true )
);
assert_test(
	'CSV dates already expressed as text remain unchanged',
	is_array( $csv_data ) && '31/12/2024' === $csv_data['rows'][0][0],
	var_export( $csv_data, true )
);

unlink( $file_path );
unlink( $csv_path );

if ( 0 !== $failures ) {
	exit( 1 );
}

echo "Excel date import regression tests passed.\n";
