<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VolunteerInquiryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('volunteer_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('mobile_no', 30);
            $table->string('alt_mobile_no', 30)->nullable();
            $table->string('email');
            $table->text('address');
            $table->string('pin_code', 10);
            $table->string('aadhar_card_path');
            $table->string('pan_card_path');
            $table->string('image_path');
            $table->timestamps();
        });

        $addAadhaarSides = require database_path('migrations/2026_12_19_000001_add_aadhaar_side_paths_to_volunteer_inquiries.php');
        $addAadhaarSides->up();
    }

    public function test_inquiry_requires_both_aadhaar_sides(): void
    {
        $response = $this->from(route('volunteers'))->post(route('volunteer_inquiries.store'), [
            'name' => 'Test Volunteer',
            'mobile_no' => '9876543210',
            'alt_mobile_no' => '9876543211',
            'email' => 'volunteer@example.test',
            'address' => 'Kolhapur',
            'pin_code' => '416001',
            'pan_card' => UploadedFile::fake()->create('pan.pdf', 100, 'application/pdf'),
            'image' => $this->uploadedImage('photo.jpg'),
        ]);

        $response->assertRedirect(route('volunteers'));
        $response->assertSessionHasErrors(['aadhar_front', 'aadhar_back']);
        $this->assertDatabaseCount('volunteer_inquiries', 0);
    }

    public function test_valid_inquiry_keeps_documents_private_and_admin_can_download_them(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->post(route('volunteer_inquiries.store'), [
            'name' => 'Test Volunteer',
            'mobile_no' => '9876543210',
            'alt_mobile_no' => '9876543211',
            'email' => 'volunteer@example.test',
            'address' => 'Kolhapur',
            'pin_code' => '416001',
            'aadhar_front' => $this->uploadedImage('front.jpg'),
            'aadhar_back' => $this->uploadedImage('back.jpg'),
            'pan_card' => UploadedFile::fake()->create('pan.pdf', 100, 'application/pdf'),
            'image' => $this->uploadedImage('photo.jpg'),
        ])->assertRedirect(route('volunteers'));

        $inquiry = \App\Models\VolunteerInquiry::firstOrFail();
        $this->assertSame($inquiry->aadhar_front_path, $inquiry->aadhar_card_path);
        Storage::disk('local')->assertExists($inquiry->aadhar_front_path);
        Storage::disk('local')->assertExists($inquiry->aadhar_back_path);
        Storage::disk('local')->assertExists($inquiry->pan_card_path);
        Storage::disk('local')->assertExists($inquiry->image_path);
        Storage::disk('public')->assertMissing($inquiry->image_path);

        $this->get(route('dashboard.volunteer_inquiries.document', [$inquiry->id, 'aadhar-front']))
            ->assertRedirect(route('admin.login'));

        $this->withSession(['admin_auth' => true])
            ->get(route('dashboard.volunteer_inquiries.document', [$inquiry->id, 'aadhar-front']))
            ->assertDownload();

        $pdfResponse = $this->withSession(['admin_auth' => true])
            ->get(route('dashboard.volunteer_inquiries.download', $inquiry->id))
            ->assertOk()
            ->assertDownload('volunteer-registration-' . $inquiry->id . '.pdf');

        $profilePhotoUrl = route('dashboard.volunteer_inquiries.profile_photo', $inquiry->id);
        $this->withSession(['admin_auth' => false])
            ->get($profilePhotoUrl)
            ->assertRedirect(route('admin.login'));

        $photoResponse = $this->withSession(['admin_auth' => true])->get($profilePhotoUrl);
        $photoResponse->assertDownload('volunteer_test_volunteer_profile.jpg');
        $this->assertSame(
            Storage::disk('local')->get($inquiry->image_path),
            $photoResponse->streamedContent()
        );

        $this->withSession(['admin_auth' => true])
            ->get(route('dashboard.volunteer_inquiries'))
            ->assertSee('Download profile photo', false);

        Storage::disk('local')->delete($inquiry->image_path);
        $this->withSession(['admin_auth' => true])->get($profilePhotoUrl)->assertNotFound();
        $this->withSession(['admin_auth' => true])
            ->get(route('dashboard.volunteer_inquiries'))
            ->assertDontSee('Download profile photo', false);
    }

    public function test_camera_capture_can_be_submitted_without_gallery_selection(): void
    {
        Storage::fake('local');

        $this->post(route('volunteer_inquiries.store'), [
            'name' => 'Camera Volunteer',
            'mobile_no' => '9876543210',
            'alt_mobile_no' => '9876543211',
            'email' => 'camera@example.test',
            'address' => 'Kolkatta',
            'pin_code' => '700154',
            'aadhar_front' => $this->uploadedImage('front.jpg'),
            'aadhar_back' => $this->uploadedImage('back.jpg'),
            'pan_card' => UploadedFile::fake()->create('pan.pdf', 100, 'application/pdf'),
            'image_camera' => $this->uploadedImage('camera.jpg'),
        ])->assertRedirect(route('volunteers'));

        $inquiry = \App\Models\VolunteerInquiry::firstOrFail();
        Storage::disk('local')->assertExists($inquiry->image_path);
    }

    public function test_camera_captures_can_be_used_for_aadhaar_pan_and_profile_photos(): void
    {
        Storage::fake('local');

        $this->post(route('volunteer_inquiries.store'), [
            'name' => 'Camera Volunteer',
            'mobile_no' => '9876543210',
            'alt_mobile_no' => '9876543211',
            'email' => 'camera-documents@example.test',
            'address' => 'Kolkatta',
            'pin_code' => '700154',
            'aadhar_front_camera' => $this->uploadedImage('front-camera.jpg'),
            'aadhar_back_camera' => $this->uploadedImage('back-camera.jpg'),
            'pan_card_camera' => $this->uploadedImage('pan-camera.jpg'),
            'image_camera' => $this->uploadedImage('profile-camera.jpg'),
        ])->assertRedirect(route('volunteers'));

        $inquiry = \App\Models\VolunteerInquiry::firstOrFail();
        Storage::disk('local')->assertExists($inquiry->aadhar_front_path);
        Storage::disk('local')->assertExists($inquiry->aadhar_back_path);
        Storage::disk('local')->assertExists($inquiry->pan_card_path);
        Storage::disk('local')->assertExists($inquiry->image_path);
    }

    public function test_public_inquiry_form_offers_camera_and_gallery_uploads(): void
    {
        Schema::create('volunteers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('designation')->nullable();
            $table->string('profile_pic')->nullable();
            $table->timestamps();
        });
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        $this->get(route('volunteers'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="aadhar_front_camera"', false)
            ->assertSee('name="aadhar_back_camera"', false)
            ->assertSee('name="pan_card_camera"', false)
            ->assertSee('name="image_camera"', false)
            ->assertSee('capture="environment"', false);
    }

    public function test_volunteer_admin_routes_require_admin_authentication(): void
    {
        $this->get(route('dashboard.volunteers'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('dashboard.volunteer_inquiries'))
            ->assertRedirect(route('admin.login'));
    }

    private function uploadedImage(string $filename): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $filename,
            file_get_contents(public_path('assests/images/slide1.jpg'))
        );
    }
}
