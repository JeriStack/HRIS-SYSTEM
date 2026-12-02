<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\MailService;

class MailServiceTest extends TestCase
{
    private array $testConfig;

    protected function setUp(): void
    {
        $this->testConfig = [
            'driver'     => 'smtp',
            'host'       => 'smtp.gmail.com',
            'port'       => 587,
            'encryption' => 'tls',
            'username'   => 'test-sender@example.com',
            'password'   => 'test-app-password',
            'from'       => [
                'address' => 'no-reply@hris.local',
                'name'    => 'HRIS Security',
            ],
            'timeout'    => 5,
            'debug'      => 0,
        ];
    }

    public function test_mail_service_mock_mode_captures_outbound_emails(): void
    {
        $mailService = new MailService($this->testConfig, true);
        $this->assertTrue($mailService->isMockMode());

        $sent = $mailService->sendOtpEmail(
            'employee@company.local',
            'David Cruz',
            '482910',
            5
        );

        $this->assertTrue($sent);
        $sentMails = $mailService->getSentMails();
        $this->assertCount(1, $sentMails);

        $mail = $sentMails[0];
        $this->assertSame('employee@company.local', $mail['to_address']);
        $this->assertSame('David Cruz', $mail['to_name']);
        $this->assertStringContainsString('482910', $mail['subject']);
        $this->assertStringContainsString('482910', $mail['html_body']);
        $this->assertStringContainsString('5 minutes', $mail['html_body']);
        $this->assertStringContainsString('Never share this code', $mail['html_body']);
        $this->assertStringContainsString('482910', $mail['alt_body']);
    }

    public function test_send_mail_in_mock_mode_accumulates_and_clears_records(): void
    {
        $mailService = new MailService($this->testConfig, true);

        $mailService->sendMail('user1@company.local', 'User One', 'Test 1', '<p>Body 1</p>');
        $mailService->sendMail('user2@company.local', 'User Two', 'Test 2', '<p>Body 2</p>');

        $this->assertCount(2, $mailService->getSentMails());

        $mailService->clearSentMails();
        $this->assertCount(0, $mailService->getSentMails());
    }

    public function test_plain_text_template_contains_all_security_warnings(): void
    {
        $mailService = new MailService($this->testConfig, true);
        $mailService->sendOtpEmail('hr01@company.local', 'Marcus Tan', '918234', 5);

        $sentMails = $mailService->getSentMails();
        $mail = $sentMails[0];

        $this->assertStringContainsString('918234', $mail['alt_body']);
        $this->assertStringContainsString('SECURITY ADVISORY', $mail['alt_body']);
        $this->assertStringContainsString('Never share this verification code', $mail['alt_body']);
        $this->assertStringContainsString('5 minutes', $mail['alt_body']);
    }

    public function test_sensitive_passwords_are_never_exposed_in_error_logs(): void
    {
        // Force an invalid SMTP connection in non-mock mode to verify safe error masking
        $failingConfig = array_merge($this->testConfig, [
            'host'     => '127.0.0.1',
            'port'     => 19899, // Unreachable port
            'password' => 'SuperSecretPassword999!',
            'timeout'  => 1,
        ]);

        $tempLog = tempnam(sys_get_temp_dir(), 'mail_err');
        $oldLog = ini_get('error_log');
        ini_set('error_log', $tempLog);

        try {
            $mailService = new MailService($failingConfig, false);
            $result = $mailService->sendMail('test@test.local', 'Test', 'Subject', 'Body');

            $this->assertFalse($result, 'Connection to closed port must fail gracefully.');
            $lastError = (string)$mailService->getLastError();
            $this->assertStringNotContainsString('SuperSecretPassword999!', $lastError, 'SMTP password must never be exposed in error logs.');
            
            // Also assert the masked password is NOT in the error_log output file
            if (file_exists($tempLog)) {
                $loggedContent = file_get_contents($tempLog);
                $this->assertStringNotContainsString('SuperSecretPassword999!', $loggedContent, 'SMTP password must not be written to error log file.');
            }
        } finally {
            if ($oldLog !== false) {
                ini_set('error_log', $oldLog);
            }
            if (file_exists($tempLog)) {
                @unlink($tempLog);
            }
        }
    }

    public function test_mail_mock_mode_env_override_controls_auto_mocking_in_testing_env(): void
    {
        $prevMockEnv = getenv('MAIL_MOCK_MODE');
        $mailpitConfig = array_merge($this->testConfig, [
            'host'     => '127.0.0.1',
            'port'     => 1025,
            'username' => '',
            'password' => '',
        ]);

        try {
            putenv('MAIL_MOCK_MODE');
            $defaultService = new MailService($mailpitConfig);
            $this->assertTrue($defaultService->isMockMode(), 'Empty username in APP_ENV=testing should default to mock mode.');

            putenv('MAIL_MOCK_MODE=false');
            $liveDeliveryService = new MailService($mailpitConfig);
            $this->assertFalse($liveDeliveryService->isMockMode(), 'MAIL_MOCK_MODE=false must allow live SMTP delivery to Mailpit even in testing.');

            $forcedMockService = new MailService($mailpitConfig, true);
            $this->assertTrue($forcedMockService->isMockMode(), 'Explicit constructor $mockMode=true must remain authoritative.');
        } finally {
            putenv($prevMockEnv === false ? 'MAIL_MOCK_MODE' : "MAIL_MOCK_MODE={$prevMockEnv}");
        }
    }

    public function test_brevo_api_driver_sends_expected_json_payload_and_rewrites_logo_url(): void
    {
        $captured = [];
        $config = array_merge($this->testConfig, [
            'driver'  => 'brevo',
            'api_key' => 'xkeysib-test-secret-key',
            'from'    => [
                'address' => 'sender@example.com',
                'name'    => 'NEXORA HR',
            ],
        ]);

        $service = new class ($config, false, $captured) extends MailService {
            /** @var array<string, mixed> */
            private array $capturedRef;

            /**
             * @param array<string, mixed> $config
             * @param array<string, mixed> $capturedRef
             */
            public function __construct(array $config, bool $mockMode, array &$capturedRef)
            {
                parent::__construct($config, $mockMode);
                $this->capturedRef = &$capturedRef;
            }

            protected function postJson(string $url, array $headers, array $payload, int $timeout): array
            {
                $this->capturedRef = [
                    'url'     => $url,
                    'headers' => $headers,
                    'payload' => $payload,
                    'timeout' => $timeout,
                ];
                return ['status' => 201, 'body' => '{"messageId":"<abc@brevo>"}', 'error' => ''];
            }
        };

        $sent = $service->sendOtpEmail('admin@example.com', 'System Admin', '654321', 5);

        $this->assertTrue($sent);
        $this->assertSame('https://api.brevo.com/v3/smtp/email', $captured['url']);
        $this->assertContains('api-key: xkeysib-test-secret-key', $captured['headers']);
        $this->assertSame('sender@example.com', $captured['payload']['sender']['email']);
        $this->assertSame('admin@example.com', $captured['payload']['to'][0]['email']);
        $this->assertStringContainsString('654321', $captured['payload']['htmlContent']);
        $this->assertStringContainsString('654321', $captured['payload']['textContent']);
        $this->assertStringNotContainsString('cid:hris_logo', $captured['payload']['htmlContent']);
    }

    public function test_resend_api_driver_masks_api_key_on_failure(): void
    {
        $config = array_merge($this->testConfig, [
            'driver'  => 'resend',
            'api_key' => 're_super_secret_token_12345',
        ]);

        $tempLog = tempnam(sys_get_temp_dir(), 'mail_api_err');
        $oldLog = ini_get('error_log');
        ini_set('error_log', $tempLog);

        try {
            $service = new class ($config, false) extends MailService {
                protected function postJson(string $url, array $headers, array $payload, int $timeout): array
                {
                    return [
                        'status' => 401,
                        'body'   => '{"message":"Invalid key re_super_secret_token_12345"}',
                        'error'  => '',
                    ];
                }
            };

            $sent = $service->sendMail('admin@example.com', 'Admin', 'Test', '<p>Hi</p>');

            $this->assertFalse($sent);
            $this->assertStringNotContainsString('re_super_secret_token_12345', (string)$service->getLastError());
            $this->assertStringContainsString('***', (string)$service->getLastError());

            if (file_exists($tempLog)) {
                $logged = (string)file_get_contents($tempLog);
                $this->assertStringNotContainsString('re_super_secret_token_12345', $logged);
            }
        } finally {
            if ($oldLog !== false) {
                ini_set('error_log', $oldLog);
            }
            if (file_exists($tempLog)) {
                @unlink($tempLog);
            }
        }
    }
}
