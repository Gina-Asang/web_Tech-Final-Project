<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\IndividualProfile;
use App\Models\JobApplication;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Verifies the role redirects and server-side boundaries for marketplace use.
 *
 * Each test runs its database writes inside a transaction and rolls them back.
 * The schema must already exist; the test suite never creates or resets tables.
 */
class RoleAndServiceAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_registration_creates_all_three_roles_and_redirects_to_valid_dashboards(): void
    {
        $roles = [
            'individual' => ['individual', false, 'dashboard'],
            'service_provider' => ['individual', true, 'dashboard.provider'],
            'business' => ['business', null, 'dashboard.business'],
        ];

        $phoneSequence = 0;
        foreach ($roles as $role => [$accountType, $offersServices, $dashboard]) {
            $phoneSequence++;
            $email = $this->uniqueTestEmail($role);
            $response = $this->post(route('register.store'), [
                'name' => ucfirst(str_replace('_', ' ', $role)),
                'email' => $email,
                'phone' => $this->uniqueTestPhone($phoneSequence),
                'registration_role' => $role,
                'organization_name' => $role === 'business' ? 'Example Organisation' : null,
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'terms' => '1',
            ]);

            $response->assertRedirect(route($dashboard));
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($accountType, $user->account_type);

            if ($accountType === 'individual') {
                $this->assertSame($offersServices, $user->individualProfile->offers_services);
            } else {
                $this->assertSame('Example Organisation', $user->businessProfile->organisation_name);
            }

            $this->get(route($dashboard))->assertOk();
        }
    }

    public function test_profile_update_does_not_change_customer_provider_capability(): void
    {
        $user = $this->individual('profile@example.test');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'phone' => $user->phone,
                'location' => 'Accra',
                'about' => 'Customer profile text.',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertFalse($user->fresh()->offersServices());
    }

    public function test_customers_can_browse_service_details_and_submit_booking_requests(): void
    {
        $customer = $this->individual('customer@example.test');
        $provider = $this->provider('customer-provider@example.test');
        $service = $this->serviceFor($provider, 'Customer-visible service');

        $this->actingAs($customer)
            ->get(route('services.index'))
            ->assertOk()
            ->assertSee('Customer-visible service');

        $this->get(route('services.show', $service->id))->assertOk();

        $this->post(route('bookings.store', $service), [
            'requested_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'location' => 'Accra',
            'description' => 'Please contact me about this service.',
        ])->assertRedirect(route('bookings.index'));

        $booking = Booking::where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame($provider->id, $booking->provider_id);
        $this->assertSame('pending', $booking->status);
    }

    public function test_providers_cannot_browse_marketplace_or_open_another_providers_service(): void
    {
        $provider = $this->provider('provider-one@example.test');
        $otherProvider = $this->provider('provider-two@example.test');
        $ownService = $this->serviceFor($provider, 'My private workspace service');
        $otherService = $this->serviceFor($otherProvider, 'Another provider service');

        $this->actingAs($provider)
            ->get(route('services.index'))
            ->assertForbidden();

        $this->get(route('api.services.index'))->assertForbidden();
        $this->get(route('api.services.suggestions', ['q' => 'an']))->assertForbidden();

        $this->get(route('services.show', $ownService->id))
            ->assertOk()
            ->assertSee('My private workspace service')
            ->assertDontSee('Another provider service');

        $this->get(route('services.show', $otherService->id))->assertNotFound();

        // Providers cannot bypass the UI by posting a booking for another listing.
        $this->get(route('bookings.create', $otherService))->assertForbidden();
        $this->post(route('bookings.store', $otherService), [
            'requested_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'location' => 'Accra',
        ])->assertForbidden();

        $this->get(route('my-services.index'))
            ->assertOk()
            ->assertSee('My private workspace service')
            ->assertDontSee('Another provider service');
    }

    public function test_only_providers_can_manage_services_and_provider_booking_actions_are_owner_scoped(): void
    {
        $customer = $this->individual('ordinary-customer@example.test');
        $provider = $this->provider('booking-provider@example.test');
        $otherProvider = $this->provider('booking-other-provider@example.test');
        $service = $this->serviceFor($provider, 'Owned booking service');
        $otherService = $this->serviceFor($otherProvider, 'Unrelated booking service');

        $this->actingAs($customer)->get(route('services.create'))->assertForbidden();

        $this->actingAs($provider)
            ->get(route('services.create'))
            ->assertOk();

        $booking = Booking::create([
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'requested_at' => now()->addDay(),
            'location' => 'Accra',
            'status' => 'pending',
        ]);
        $unrelatedBooking = Booking::create([
            'customer_id' => $customer->id,
            'provider_id' => $otherProvider->id,
            'service_id' => $otherService->id,
            'requested_at' => now()->addDay(),
            'location' => 'Kumasi',
            'status' => 'pending',
        ]);

        $this->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Owned booking service')
            ->assertDontSee('Unrelated booking service');

        $this->patch(route('bookings.status', $booking), ['status' => 'accepted'])
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'changed_by' => $provider->id,
            'new_status' => 'accepted',
        ]);

        $this->patch(route('bookings.status', $unrelatedBooking), ['status' => 'accepted'])
            ->assertForbidden();

        $this->assertDatabaseHas('bookings', [
            'id' => $unrelatedBooking->id,
            'status' => 'pending',
        ]);
    }

    public function test_individual_dashboard_counts_existing_job_applications_table(): void
    {
        $user = $this->individual('applicant@example.test');
        $business = User::factory()->create([
            'account_type' => 'business',
            'email' => $this->uniqueTestEmail('application-business'),
        ]);
        $posting = $business->jobPostings()->create([
            'title' => 'Existing posting',
            'description' => 'A test posting.',
            'location' => 'Accra',
            'employment_type' => 'full_time',
            'status' => 'open',
        ]);
        JobApplication::create([
            'job_posting_id' => $posting->id,
            'user_id' => $user->id,
            'cv_path' => 'private-cvs/example.pdf',
            'status' => 'submitted',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Applications submitted')
            ->assertSee('1');
    }

    public function test_customer_dashboard_uses_the_sidebar_layout_and_loads_required_assets(): void
    {
        $user = $this->individual('sidebar-customer@example.test');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jobs &amp; Opportunities', false)
            ->assertSee('My Applications')
            ->assertSee('Browse Services')
            ->assertSee('offcanvas-lg')
            ->assertSee(asset('css/customer-dashboard.css'))
            ->assertSee('Recently posted opportunities');
    }

    public function test_customer_can_update_profile_and_manage_an_optional_picture(): void
    {
        Storage::fake('public');
        $user = $this->individual('profile-edit@example.test');
        $initialCompletion = $user->profileCompletionPercentage();
        $updatedPhone = $this->uniqueTestPhone();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(asset('css/customer-dashboard.css'))
            ->assertSee(asset('js/customer-profile.js'))
            ->assertDontSee('What are you interested in?');

        // Saving all required text fields works without selecting a picture.
        $this->put(route('profile.update'), [
            'name' => 'Updated Customer',
            'phone' => $updatedPhone,
            'location' => 'Accra',
            'about' => 'A short introduction.',
        ])->assertRedirect(route('profile.show'));

        $user->refresh();
        $this->assertSame('Updated Customer', $user->name);
        $this->assertSame($updatedPhone, $user->phone);
        $this->assertLessThan(100, $initialCompletion);
        $this->assertSame(100, $user->profileCompletionPercentage());
        $this->assertNull($user->individualProfile->profile_photo);

        $firstPhoto = $this->fakePng('first.png');
        $this->put(route('profile.update'), [
            'name' => $user->name,
            'phone' => $user->phone,
            'location' => 'Accra',
            'about' => 'A short introduction.',
            'profile_photo' => $firstPhoto,
        ])->assertRedirect(route('profile.show'));

        $user->refresh();
        $firstPath = $user->individualProfile->profile_photo;
        Storage::disk('public')->assertExists($firstPath);
        $this->assertSame(100, $user->profileCompletionPercentage());

        $secondPhoto = $this->fakePng('second.png');
        $this->put(route('profile.update'), [
            'name' => $user->name,
            'phone' => $user->phone,
            'location' => 'Accra',
            'about' => 'A short introduction.',
            'profile_photo' => $secondPhoto,
        ])->assertRedirect(route('profile.show'));

        $user->refresh();
        $secondPath = $user->individualProfile->profile_photo;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->put(route('profile.update'), [
            'name' => $user->name,
            'phone' => $user->phone,
            'location' => 'Accra',
            'about' => 'A short introduction.',
            'remove_profile_photo' => '1',
        ])->assertRedirect(route('profile.show'));

        $user->refresh();
        $this->assertNull($user->individualProfile->profile_photo);
        Storage::disk('public')->assertMissing($secondPath);
        $this->assertSame(100, $user->profileCompletionPercentage());
    }

    public function test_profile_edit_does_not_remove_provider_capability(): void
    {
        $provider = $this->provider('profile-provider@example.test');

        $this->actingAs($provider)
            ->put(route('profile.update'), [
                'name' => $provider->name,
                'phone' => $provider->phone,
                'location' => 'Tema',
                'about' => 'Provider introduction.',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertTrue($provider->fresh()->offersServices());
    }

    /**
     * Create an individual customer record with its one-to-one profile.
     * The profile row is required because provider capability lives there.
     */
    private function individual(string $email): User
    {
        $user = User::factory()->create([
            'email' => $this->uniqueTestEmail($email),
            'account_type' => 'individual',
        ]);

        IndividualProfile::create([
            'user_id' => $user->id,
            'offers_services' => false,
            'interest_mode' => 'find_employment',
        ]);

        return $user;
    }

    /**
     * Add a per-test UUID so fixture emails cannot collide with application
     * accounts or records left behind by another test process.
     */
    private function uniqueTestEmail(string $label): string
    {
        $safeLabel = preg_replace('/[^a-z0-9-]+/i', '-', $label);

        return $safeLabel . '-' . Str::uuid() . '@example.test';
    }

    /**
     * Generate a valid-looking unique phone value for registration fixtures.
     */
    private function uniqueTestPhone(int $sequence = 0): string
    {
        return '+233' . random_int(100000000, 999999999) . $sequence;
    }

    /**
     * Create a provider as an individual plus the capability flag that gates
     * provider-only routes, rather than inventing a separate account type.
     */
    private function provider(string $email): User
    {
        $user = $this->individual($email);
        $user->individualProfile()->update([
            'offers_services' => true,
            'interest_mode' => 'offer_services',
        ]);

        return $user->fresh();
    }

    /**
     * Persist a service owned by the supplied provider and attach it to a real
     * category, matching the foreign keys used by the marketplace views.
     */
    private function serviceFor(User $provider, string $title): Service
    {
        $category = Category::firstOrCreate(
            ['name' => 'Test services'],
            ['type' => 'informal', 'description' => 'For access tests.', 'is_active' => true]
        );

        return Service::create([
            'user_id' => $provider->id,
            'category_id' => $category->id,
            'title' => $title,
            'description' => 'Service used to verify role permissions.',
            'price_type' => 'fixed',
            'price' => 100,
            'location' => 'Accra',
            'availability' => 'Weekdays',
            'status' => 'active',
        ]);
    }

    /**
     * Make a valid one-pixel PNG fixture without requiring the optional GD
     * extension, so upload validation is tested with actual image bytes.
     */
    private function fakePng(string $name): UploadedFile
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r4sAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent($name, $contents);
    }
}
