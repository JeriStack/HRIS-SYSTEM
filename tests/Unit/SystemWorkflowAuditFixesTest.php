<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Leave\Commands\CancelLeaveCommand;
use App\Models\SupportTicketHandler;
use App\Realtime\EventAuthorizer;
use App\Realtime\Identity;
use App\Realtime\NotificationPayload;
use App\Services\SupportAccessService;
use Core\PermissionMiddleware;
use PHPUnit\Framework\TestCase;

final class SystemWorkflowAuditFixesTest extends TestCase
{
    public function testPermissionMiddlewareAcceptsSingleStringAndMultiPermissionArray(): void
    {
        $single = new PermissionMiddleware('reports.view');
        $multi = new PermissionMiddleware(['leave.cancel', 'leave.cancel_own']);

        $this->assertInstanceOf(PermissionMiddleware::class, $single);
        $this->assertInstanceOf(PermissionMiddleware::class, $multi);
    }

    public function testCancelLeaveCommandPreservesOptionalActorUserId(): void
    {
        $legacy = new CancelLeaveCommand(10, 42, false, null);
        $this->assertNull($legacy->actorUserId);

        $hrCancel = new CancelLeaveCommand(10, 0, true, 'Schedule revised', 7);
        $this->assertSame(0, $hrCancel->requestingUserId);
        $this->assertSame(7, $hrCancel->actorUserId);
        $this->assertTrue($hrCancel->isHrOrAdmin);
        $this->assertSame('Schedule revised', $hrCancel->reason);
    }

    public function testNotificationPayloadSupportsSecurityReminderReportAndRoleSafeLinks(): void
    {
        $secRow = NotificationPayload::fromRow([
            'id'             => 1,
            'event_type'     => EventAuthorizer::SECURITY_DEVICE_ALERT,
            'entity_id'      => 0,
            'created_ts'     => 1700000000,
            'recipient_role' => 'employee',
        ]);
        $this->assertNotNull($secRow);
        $this->assertSame('account/security', $secRow['data']['link']);

        $remRow = NotificationPayload::fromRow([
            'id'             => 2,
            'event_type'     => EventAuthorizer::LEAVE_REMINDER,
            'entity_id'      => 12,
            'created_ts'     => 1700000000,
            'recipient_role' => 'hr',
        ]);
        $this->assertNotNull($remRow);
        $this->assertSame('leaves/12', $remRow['data']['link']);

        $repRow = NotificationPayload::fromRow([
            'id'             => 3,
            'event_type'     => EventAuthorizer::REPORT_READY,
            'entity_id'      => 0,
            'created_ts'     => 1700000000,
            'recipient_role' => 'admin',
        ]);
        $this->assertNotNull($repRow);
        $this->assertSame('reports', $repRow['data']['link']);

        // Admin should not be routed to employee-only announcement or profile routes
        $this->assertSame(
            'hr/announcements/55',
            NotificationPayload::linkFor(EventAuthorizer::ANNOUNCEMENT_PUBLISHED, 55, 'admin')
        );
        $this->assertSame(
            'admin/dashboard',
            NotificationPayload::linkFor(EventAuthorizer::PROFILE_UPDATED, 12, 'admin')
        );
        // HR support notifications should deep-link using ticket ref when provided
        $this->assertSame(
            'admin/support/tickets/HRS-2026-00009',
            NotificationPayload::linkFor(EventAuthorizer::HR_SUPPORT_SUBMITTED, 9, 'admin', 'HRS-2026-00009')
        );
    }

    public function testEventAuthorizerPermitsLeaveReminderAndReportReadyForHrAndAdminOnly(): void
    {
        $authorizer = new EventAuthorizer();
        $hr = new Identity(2, 'hr', null, 'sess-hr', time() + 600);
        $admin = new Identity(1, 'admin', null, 'sess-admin', time() + 600);
        $emp = new Identity(5, 'employee', 10, 'sess-emp', time() + 600);

        $this->assertTrue($authorizer->canDeliver($hr, [
            'user_id'          => 2,
            'recipient_status' => 'Active',
            'recipient_role'   => 'hr',
            'event_type'       => EventAuthorizer::LEAVE_REMINDER,
            'owner_matches'    => 0,
        ]));
        $this->assertTrue($authorizer->canDeliver($admin, [
            'user_id'          => 1,
            'recipient_status' => 'Active',
            'recipient_role'   => 'admin',
            'event_type'       => EventAuthorizer::REPORT_READY,
            'owner_matches'    => 0,
        ]));
        $this->assertFalse($authorizer->canDeliver($emp, [
            'user_id'          => 5,
            'recipient_status' => 'Active',
            'recipient_role'   => 'employee',
            'event_type'       => EventAuthorizer::REPORT_READY,
            'owner_matches'    => 0,
        ]));
    }

    public function testSupportAccessRestrictsStandardAssignmentToHrRole(): void
    {
        $access = new SupportAccessService();
        $handlerStub = $this->createStub(SupportTicketHandler::class);
        $handlerStub->method('isAuthorizedConfidentialHandler')->willReturn(false);

        $standardTicket = [
            'id'                  => 1,
            'is_confidential'     => 0,
            'escalated_flag'      => 0,
            'subject_employee_id' => null,
            'employee_id'         => 10,
        ];
        $escalatedConfTicket = [
            'id'                  => 2,
            'is_confidential'     => 1,
            'escalated_flag'      => 1,
            'subject_employee_id' => null,
            'employee_id'         => 10,
        ];

        $adminUser = ['id' => 1, 'role' => 'admin', 'status' => 'Active', 'employee_id' => null];
        $hrUser = ['id' => 2, 'role' => 'hr', 'status' => 'Active', 'employee_id' => null];

        $this->assertFalse($access->canReceiveAssignment($adminUser, $standardTicket, $handlerStub));
        $this->assertTrue($access->canReceiveAssignment($hrUser, $standardTicket, $handlerStub));
        $this->assertTrue($access->canReceiveAssignment($adminUser, $escalatedConfTicket, $handlerStub));
    }
}
