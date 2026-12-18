<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use App\Notifications\AppointmentReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Provider $provider;

    private Service $service;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // Sunday 2026-12-20, 08:00 Asia/Riyadh — before opening time.
        $this->travelTo(Carbon::parse('2026-12-20 08:00:00', 'Asia/Riyadh'));

        $branch = Branch::factory()->create();
        $this->service = Service::factory()->create([
            'duration_minutes' => 30,
            'buffer_minutes' => 10,
        ]);
        $this->provider = Provider::factory()->create(['branch_id' => $branch->id]);
        $this->provider->services()->attach($this->service);

        // Sunday 09:00–17:00 with a 13:00–14:00 break.
        WorkingHour::factory()->create([
            'provider_id' => $this->provider->id,
            'weekday' => Carbon::SUNDAY,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_start' => '13:00',
            'break_end' => '14:00',
        ]);

        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    private function availabilityStarts(): array
    {
        $response = $this->getJson(
            "/api/providers/{$this->provider->id}/availability?date=2026-12-20&service_id={$this->service->id}"
        );

        $response->assertOk();

        return collect($response->json('slots'))
            ->map(fn ($slot) => Carbon::parse($slot['starts_at'])->format('H:i'))
            ->all();
    }

    private function bookPayload(string $time): array
    {
        return [
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'starts_at' => "2026-12-20 {$time}:00",
        ];
    }

    public function test_availability_generates_slots_and_respects_the_break(): void
    {
        $starts = $this->availabilityStarts();

        $this->assertContains('09:00', $starts);
        $this->assertContains('12:20', $starts);   // ends 12:50, before the break
        $this->assertNotContains('13:00', $starts); // inside the break
        $this->assertNotContains('13:40', $starts); // would overlap the break
        $this->assertContains('14:20', $starts);   // first slot after the break
    }

    public function test_availability_excludes_booked_slots(): void
    {
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/appointments', $this->bookPayload('09:00'))->assertCreated();

        $starts = $this->availabilityStarts();

        $this->assertNotContains('09:00', $starts);
        $this->assertContains('09:40', $starts);
    }

    public function test_double_booking_is_rejected_with_409(): void
    {
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/appointments', $this->bookPayload('10:20'))->assertCreated();

        $otherCustomer = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($otherCustomer);
        $this->postJson('/api/appointments', $this->bookPayload('10:20'))
            ->assertStatus(409);

        $this->assertSame(1, Appointment::count());
    }

    public function test_cancelling_frees_the_slot(): void
    {
        Sanctum::actingAs($this->customer);
        $appointmentId = $this->postJson('/api/appointments', $this->bookPayload('09:00'))
            ->assertCreated()
            ->json('data.id');

        $this->patchJson("/api/appointments/{$appointmentId}/cancel", ['reason' => 'تغيّر جدولي'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertContains('09:00', $this->availabilityStarts());

        // And the freed slot can be booked again.
        $this->postJson('/api/appointments', $this->bookPayload('09:00'))->assertCreated();
    }

    public function test_rescheduling_into_a_conflict_is_rejected(): void
    {
        Sanctum::actingAs($this->customer);
        $firstId = $this->postJson('/api/appointments', $this->bookPayload('09:00'))
            ->assertCreated()->json('data.id');

        $otherCustomer = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($otherCustomer);
        $this->postJson('/api/appointments', $this->bookPayload('10:20'))->assertCreated();

        Sanctum::actingAs($this->customer);
        $this->patchJson("/api/appointments/{$firstId}/reschedule", [
            'starts_at' => '2026-12-20 10:20:00',
        ])->assertStatus(409);
    }

    public function test_rescheduling_to_a_free_slot_succeeds(): void
    {
        Sanctum::actingAs($this->customer);
        $appointmentId = $this->postJson('/api/appointments', $this->bookPayload('09:00'))
            ->assertCreated()->json('data.id');

        $this->patchJson("/api/appointments/{$appointmentId}/reschedule", [
            'starts_at' => '2026-12-20 11:00:00',
        ])->assertOk();

        $this->assertSame(
            '11:00',
            Appointment::find($appointmentId)->starts_at->format('H:i')
        );
    }

    public function test_guest_cannot_book(): void
    {
        $this->postJson('/api/appointments', $this->bookPayload('09:00'))
            ->assertUnauthorized();
    }

    public function test_customer_cannot_access_admin_endpoints(): void
    {
        Sanctum::actingAs($this->customer);

        $this->getJson('/api/admin/stats')->assertForbidden();
        $this->getJson('/api/admin/appointments')->assertForbidden();
        $this->postJson('/api/admin/branches', ['name' => 'فرع', 'city' => 'جدة'])
            ->assertForbidden();
    }

    public function test_booking_a_service_the_provider_does_not_offer_is_rejected(): void
    {
        $otherService = Service::factory()->create();

        Sanctum::actingAs($this->customer);
        $this->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'service_id' => $otherService->id,
            'starts_at' => '2026-12-20 09:00:00',
        ])->assertUnprocessable();
    }

    public function test_availability_is_empty_for_a_service_the_provider_does_not_offer(): void
    {
        $otherService = Service::factory()->create();

        $this->getJson(
            "/api/providers/{$this->provider->id}/availability?date=2026-12-20&service_id={$otherService->id}"
        )->assertOk()->assertJsonPath('slots', []);
    }

    public function test_booking_during_the_break_is_rejected(): void
    {
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/appointments', $this->bookPayload('13:00'))
            ->assertUnprocessable();
    }

    public function test_reminder_command_sends_each_reminder_once(): void
    {
        Notification::fake();

        $appointment = Appointment::factory()->create([
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'branch_id' => $this->provider->branch_id,
            'starts_at' => now()->addHours(12),
            'ends_at' => now()->addHours(12)->addMinutes(30),
            'status' => Appointment::STATUS_CONFIRMED,
            'reminder_sent_at' => null,
        ]);

        $this->artisan('appointments:send-reminders')->assertSuccessful();
        $this->artisan('appointments:send-reminders')->assertSuccessful();

        Notification::assertSentToTimes($this->customer, AppointmentReminder::class, 1);
        $this->assertNotNull($appointment->fresh()->reminder_sent_at);
    }

    public function test_register_login_and_me_flow(): void
    {
        $register = $this->postJson('/api/register', [
            'name' => 'عميلة جديدة',
            'email' => 'new@mawidi.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $this->assertSame('customer', $register->json('user.role'));

        $login = $this->postJson('/api/login', [
            'email' => 'new@mawidi.test',
            'password' => 'password123',
        ])->assertOk();

        $this->withToken($login->json('token'))
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'new@mawidi.test');
    }

    public function test_admin_can_view_stats(): void
    {
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/appointments', $this->bookPayload('09:00'))->assertCreated();

        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonPath('today_appointments', 1)
            ->assertJsonPath('most_booked_service.id', $this->service->id);
    }
}
