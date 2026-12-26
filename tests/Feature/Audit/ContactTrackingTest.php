<?php

namespace Tests\Feature\Audit;

use App\Http\Controllers\PageController;
use Core\Pages\Requests\ContactRequestsRequest;
use Core\Pages\Services\ContactRequestsService;
use Illuminate\Support\Str;
use Tests\Support\IsolatedAuditTestCase;

class ContactTrackingTest extends IsolatedAuditTestCase
{
    public function test_only_committed_contact_requests_flash_a_tracking_id(): void
    {
        $service = $this->mock(ContactRequestsService::class);
        $service->shouldReceive('storeOrUpdate')->once()->andReturn(new \stdClass());
        $service->shouldReceive('storeOrUpdate')->once()->andThrow(new \RuntimeException('Simulated failure'));
        $request = $this->mock(ContactRequestsRequest::class);
        $request->shouldReceive('validated')->twice()->andReturn([]);
        $controller = new PageController($service);

        $controller->contactUsRequest($request);
        $this->assertTrue(Str::isUuid(session()->pull('contact_event_id')));
        $controller->contactUsRequest($request);
        $this->assertFalse(session()->has('contact_event_id'));
        $this->assertTrue(session()->has('error'));
    }
}
