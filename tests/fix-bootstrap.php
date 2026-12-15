<?php
/**
 * Regression checks for WordPress 7.2+ SHORTINIT HTML API bootstrap and Fix API error scrubbing.
 */

define( 'ABSPATH', '/srv/example-site/public_html/' );

function __( $text, $domain = '' ) {
	return $text;
}

function sanitize_text_field( $str ) {
	return trim( preg_replace( '/[\r\n\t]+/', ' ', strip_tags( (string) $str ) ) );
}

class WP_Error {
	private $code;
	private $message;
	public function __construct( $code = '', $message = '' ) {
		$this->code    = $code;
		$this->message = $message;
	}
	public function get_error_code() {
		return $this->code;
	}
	public function get_error_message() {
		return $this->message;
	}
}

class HRPD_Log {
	public static $entries = array();
	public static function add( string $event, string $message, array $context = array() ): void {
		self::$entries[] = array(
			'event'   => $event,
			'message' => $message,
			'context' => $context,
		);
	}
}

function check( string $label, bool $ok ): void {
	if ( ! $ok ) {
		fwrite( STDERR, "FAIL $label\n" );
		exit( 1 );
	}
	echo "PASS $label\n";
}

$root      = dirname( __DIR__ );
$bootstrap = (string) file_get_contents( $root . '/fix/includes/bootstrap.php' );

$expected_html_api = array(
	'html-api/html5-named-character-references.php',
	'html-api/class-wp-html-attribute-token.php',
	'html-api/class-wp-html-span.php',
	'html-api/class-wp-html-doctype-info.php',
	'html-api/class-wp-html-text-replacement.php',
	'html-api/class-wp-html-decoder.php',
	'html-api/class-wp-html-tag-processor.php',
	'html-api/class-wp-html-unsupported-exception.php',
	'html-api/class-wp-html-active-formatting-elements.php',
	'html-api/class-wp-html-open-elements.php',
	'html-api/class-wp-html-token.php',
	'html-api/class-wp-html-stack-event.php',
	'html-api/class-wp-html-processor-state.php',
	'html-api/class-wp-html-processor.php',
	'class-wp-block-processor.php',
);

$last_pos = -1;
foreach ( $expected_html_api as $rel ) {
	$pos = strpos( $bootstrap, "'" . $rel . "'" );
	check( "bootstrap lists $rel in order", false !== $pos && $pos > $last_pos );
	$last_pos = (int) $pos;
}

check(
	'bootstrap loads hrpd_html_api_files() right before kses.php',
	1 === preg_match( "/'kses\\.php'\\s*===\\s*\\\$hrpd_file[\\s\\S]*?hrpd_html_api_files\\(\\)/", $bootstrap )
);

require $root . '/fix/includes/class-hrpd-app.php';

$scrubbed = HRPD_App::scrub_paths( "Class 'WP_HTML_Tag_Processor' not found in /srv/example-site/public_html/wp-includes/kses.php" );
check(
	'scrub_paths strips ABSPATH',
	false === strpos( $scrubbed, '/srv/example-site/public_html/' ) && false !== strpos( $scrubbed, 'wp-includes/kses.php' )
);

$boom       = new RuntimeException( 'Broken in /srv/example-site/public_html/wp-includes/kses.php' );
$public_err = HRPD_App::exception_error( 'login', $boom, false );
check(
	'unauthenticated exception returns generic message without internals',
	'hrpd_server_error' === $public_err->get_error_code()
		&& 'Something went sideways. Reload the page and try again.' === $public_err->get_error_message()
		&& false === strpos( $public_err->get_error_message(), 'kses.php' )
);

$admin_err = HRPD_App::exception_error( 'overview', $boom, true );
check(
	'authenticated admin exception names action and cleaned message without ABSPATH',
	'hrpd_server_error' === $admin_err->get_error_code()
		&& false !== strpos( $admin_err->get_error_message(), 'overview' )
		&& false !== strpos( $admin_err->get_error_message(), 'wp-includes/kses.php' )
		&& false === strpos( $admin_err->get_error_message(), '/srv/example-site/public_html/' )
);

check(
	'activity log records api_error entries',
	2 === count( HRPD_Log::$entries ) && 'api_error' === HRPD_Log::$entries[1]['event']
);
