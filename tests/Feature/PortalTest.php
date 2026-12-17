<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientRequest;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_pages_render_for_client(): void
    {
        $this->actingAs($this->client(), 'client');
        $this->get('/portal')->assertRedirect('/portal/dashboard');
        foreach (['/dashboard', '/projects', '/invoices', '/documents', '/requests', '/profile', '/project?id=1'] as $p) {
            $this->get('/portal'.$p)->assertOk();
        }
    }

    public function test_every_query_is_scoped_to_the_signed_in_client(): void
    {
        $me = $this->client();
        $other = Client::where('email', 'hamad@example.com')->first();
        $this->actingAs($me, 'client');

        $jobs = $this->api('GET', '/portal/api/jobs')->assertOk()->json();
        $this->assertNotEmpty($jobs);
        $this->assertSame([$me->id], array_values(array_unique(array_column($jobs, 'clientId'))));

        foreach (['invoices', 'payments', 'clientRequests'] as $res) {
            $rows = $this->api('GET', "/portal/api/$res")->assertOk()->json();
            $this->assertNotContains($other->id, array_column($rows, 'clientId'), $res);
        }
        $docs = $this->api('GET', '/portal/api/documents')->json();
        $this->assertTrue(collect($docs)->every(fn ($d) => $d['shared'] && in_array($d['clientId'], [$me->id, null], true)));

        $this->assertCount(1, $this->api('GET', '/portal/api/clients')->json());
        $this->api('GET', '/portal/api/employees')->assertNotFound();      // no access to internal data
        $this->api('GET', '/portal/api/crmContacts')->assertNotFound();
        $users = $this->api('GET', '/portal/api/users')->json();
        $this->assertEqualsCanonicalizing(['id', 'name', 'email', 'phone', 'role'], array_keys($users[0]));
        $this->assertArrayNotHasKey('password', $this->api('GET', '/portal/api/clients')->json()[0]);
    }

    public function test_client_raises_and_replies_to_requests_only_on_own_projects(): void
    {
        $me = $this->client();
        $this->actingAs($me, 'client');
        $myJob = $me->projects()->first();
        $foreignJob = Client::where('email', 'hamad@example.com')->first()->projects()->first();

        $this->api('POST', '/portal/api/clientRequests', ['type' => 'change', 'subject' => 'X', 'jobId' => $foreignJob->id])->assertForbidden();

        $created = $this->api('POST', '/portal/api/clientRequests', ['type' => 'inquiry', 'subject' => 'Site visit', 'body' => 'When?', 'jobId' => $myJob->id, 'status' => 'closed'])
            ->assertCreated()->assertJsonPath('status', 'open')->json();   // client cannot set status on create
        $this->assertSame($me->id, ClientRequest::find($created['id'])->client_id);

        $this->api('PUT', '/portal/api/clientRequests/'.$created['id'], ['replies' => [['by' => 'client', 'text' => 'Thanks']]])
            ->assertOk()->assertJsonCount(1, 'replies');

        $othersRequest = ClientRequest::where('client_id', '!=', $me->id)->first();
        $this->api('PUT', '/portal/api/clientRequests/'.$othersRequest->id, ['status' => 'closed'])->assertNotFound();
        $this->api('PUT', '/portal/api/invoices/1', ['paid' => 999999])->assertForbidden();
    }

    public function test_password_change_requires_current_password(): void
    {
        $me = $this->client();
        $this->actingAs($me, 'client');
        $this->api('PUT', "/portal/api/clients/{$me->id}", ['password' => 'NewPass123', 'currentPassword' => 'wrong'])->assertStatus(422);
        $this->api('PUT', "/portal/api/clients/{$me->id}", ['password' => 'NewPass123', 'currentPassword' => 'client123'])->assertOk();
        $this->assertTrue(Hash::check('NewPass123', $me->fresh()->password));
        $other = Client::where('email', 'hamad@example.com')->first();
        $this->api('PUT', "/portal/api/clients/{$other->id}", ['name' => 'hack'])->assertForbidden();
    }
}
