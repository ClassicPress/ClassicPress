<?php
/**
 * Tests for the CP_MAIL_* constants that configure wp_mail() to use SMTP.
 *
 * PHP cannot undefine a constant, so each test runs in a separate process.
 *
 * @group pluggable
 * @group mail
 *
 * @covers ::wp_mail
 * @covers ::_wp_mail_use_smtp
 */
class Tests_Pluggable_wpMailSmtp extends WP_UnitTestCase {
	public function set_up() {
		parent::set_up();
		reset_phpmailer_instance();
	}

	public function tear_down() {
		reset_phpmailer_instance();
		parent::tear_down();
	}

	/**
	 * Sends a test mail and returns the mailer that sent it.
	 *
	 * @param string|array $headers Optional. Additional headers.
	 * @return MockPHPMailer
	 */
	private function send_test_mail( $headers = '' ) {
		$this->assertTrue( wp_mail( 'user@example.com', 'SMTP test', 'Test message.', $headers ) );

		return tests_retrieve_phpmailer_instance();
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_uses_php_mail_when_mail_host_is_not_defined() {
		$mailer = $this->send_test_mail();

		$this->assertSame( 'mail', $mailer->Mailer );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_mail_from_constants_set_sender() {
		define( 'CP_MAIL_FROM', 'sender@example.com' );
		define( 'CP_MAIL_FROM_NAME', 'Example Sender' );

		$mailer = $this->send_test_mail();

		$this->assertSame( 'sender@example.com', $mailer->From );
		$this->assertSame( 'Example Sender', $mailer->FromName );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_from_header_overrides_mail_from_constants() {
		define( 'CP_MAIL_FROM', 'sender@example.com' );
		define( 'CP_MAIL_FROM_NAME', 'Example Sender' );

		$mailer = $this->send_test_mail( 'From: Header Sender <header@example.com>' );

		$this->assertSame( 'header@example.com', $mailer->From );
		$this->assertSame( 'Header Sender', $mailer->FromName );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_mail_host_uses_tls_on_port_587_by_default() {
		define( 'CP_MAIL_HOST', 'smtp.example.com' );

		$mailer = $this->send_test_mail();

		$this->assertSame( 'smtp', $mailer->Mailer );
		$this->assertSame( 'smtp.example.com', $mailer->Host );
		$this->assertSame( 587, $mailer->Port );
		$this->assertSame( 'tls', $mailer->SMTPSecure );
		$this->assertTrue( $mailer->SMTPAutoTLS );
		$this->assertSame( 30, $mailer->Timeout );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_ssl_encryption_uses_port_465_by_default() {
		define( 'CP_MAIL_HOST', 'smtp.example.com' );
		define( 'CP_MAIL_ENCRYPTION', 'SSL' );

		$mailer = $this->send_test_mail();

		$this->assertSame( 465, $mailer->Port );
		$this->assertSame( 'ssl', $mailer->SMTPSecure );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_mail_port_overrides_default_port() {
		define( 'CP_MAIL_HOST', 'smtp.example.com' );
		define( 'CP_MAIL_ENCRYPTION', 'ssl' );
		define( 'CP_MAIL_PORT', '2465' );

		$mailer = $this->send_test_mail();

		$this->assertSame( 2465, $mailer->Port );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_mail_timeout_overrides_default_timeout() {
		define( 'CP_MAIL_HOST', 'smtp.example.com' );
		define( 'CP_MAIL_TIMEOUT', '45' );

		$mailer = $this->send_test_mail();

		$this->assertSame( 45, $mailer->Timeout );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_mail_user_turns_on_smtp_auth() {
		define( 'CP_MAIL_HOST', 'smtp.example.com' );
		define( 'CP_MAIL_USER', 'smtp-user' );
		define( 'CP_MAIL_PASSWORD', 'smtp-password' );

		$mailer = $this->send_test_mail();

		$this->assertTrue( $mailer->SMTPAuth );
		$this->assertSame( 'smtp-user', $mailer->Username );
		$this->assertSame( 'smtp-password', $mailer->Password );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_smtp_auth_is_off_without_mail_user() {
		define( 'CP_MAIL_HOST', 'smtp.example.com' );

		$mailer = $this->send_test_mail();

		$this->assertFalse( $mailer->SMTPAuth );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_none_encryption_turns_off_tls() {
		define( 'CP_MAIL_HOST', 'smtp.example.com' );
		define( 'CP_MAIL_ENCRYPTION', 'none' );

		$mailer = $this->send_test_mail();

		$this->assertSame( '', $mailer->SMTPSecure );
		$this->assertFalse( $mailer->SMTPAutoTLS );
	}
}
