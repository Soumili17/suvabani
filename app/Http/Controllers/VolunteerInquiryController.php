<?php

namespace App\Http\Controllers;

use App\Models\VolunteerInquiry;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VolunteerInquiryController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'mobile_no' => 'required|string|max:30',
            'alt_mobile_no' => 'required|string|max:30',
            'email' => 'required|email|max:255',
            'address' => 'required|string|max:1000',
            'pin_code' => 'required|digits:6',
            'aadhar_front' => 'required_without:aadhar_front_camera|image|mimes:jpg,jpeg,png,webp|max:5120',
            'aadhar_front_camera' => 'required_without:aadhar_front|image|mimes:jpg,jpeg,png,webp|max:5120',
            'aadhar_back' => 'required_without:aadhar_back_camera|image|mimes:jpg,jpeg,png,webp|max:5120',
            'aadhar_back_camera' => 'required_without:aadhar_back|image|mimes:jpg,jpeg,png,webp|max:5120',
            'pan_card' => 'required_without:pan_card_camera|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'pan_card_camera' => 'required_without:pan_card|image|mimes:jpg,jpeg,png,webp|max:5120',
            'image' => 'required_without:image_camera|image|mimes:jpg,jpeg,png,webp|max:5120',
            'image_camera' => 'required_without:image|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $validated['aadhar_front_path'] = ($request->file('aadhar_front') ?: $request->file('aadhar_front_camera'))
            ->store('volunteer-inquiries/aadhar');
        $validated['aadhar_back_path'] = ($request->file('aadhar_back') ?: $request->file('aadhar_back_camera'))
            ->store('volunteer-inquiries/aadhar');
        $validated['aadhar_card_path'] = $validated['aadhar_front_path'];
        $validated['pan_card_path'] = ($request->file('pan_card') ?: $request->file('pan_card_camera'))
            ->store('volunteer-inquiries/pan');
        $profilePhoto = $request->file('image') ?: $request->file('image_camera');
        $validated['image_path'] = $profilePhoto->store('volunteer-inquiries/images');

        unset(
            $validated['aadhar_front'],
            $validated['aadhar_front_camera'],
            $validated['aadhar_back'],
            $validated['aadhar_back_camera'],
            $validated['pan_card'],
            $validated['pan_card_camera'],
            $validated['image'],
            $validated['image_camera']
        );

        VolunteerInquiry::create($validated);

        return redirect()->route('volunteers')
            ->with('inquiry_success', 'Thank you for reaching out. We will get back to you soon.');
    }

    public function adminIndex(Request $request)
    {
        $query = VolunteerInquiry::query();

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('mobile_no', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $inquiries = $query->latest()->paginate(10)->withQueryString();

        return view('layouts.volunteer_inquiries', compact('inquiries'));
    }

    public function downloadDocument($id, string $document)
    {
        $inquiry = VolunteerInquiry::findOrFail($id);
        $paths = [
            'aadhar' => $inquiry->aadhar_card_path,
            'aadhar-front' => $inquiry->aadhar_front_path ?: $inquiry->aadhar_card_path,
            'aadhar-back' => $inquiry->aadhar_back_path,
            'pan' => $inquiry->pan_card_path,
            'photo' => $inquiry->image_path,
        ];

        abort_unless(isset($paths[$document]) && $paths[$document], 404);

        $disk = $document === 'photo' && !Storage::disk('local')->exists($paths[$document])
            ? 'public'
            : 'local';

        abort_unless(Storage::disk($disk)->exists($paths[$document]), 404);

        if ($document === 'photo') {
            return Storage::disk($disk)->response($paths[$document]);
        }

        return Storage::disk($disk)->download($paths[$document]);
    }

    public function downloadProfilePhoto($id)
    {
        $inquiry = VolunteerInquiry::findOrFail($id);
        $path = str_replace('\\', '/', (string) $inquiry->image_path);
        $disk = $inquiry->profilePhotoDisk();
        abort_unless($disk, 404);

        $extension = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ][Storage::disk($disk)->mimeType($path)] ?? null;
        abort_unless($extension, 404);

        $volunteerName = Str::slug($inquiry->name, '_') ?: (string) $inquiry->id;

        return Storage::disk($disk)->download(
            $path,
            'volunteer_' . $volunteerName . '_profile.' . $extension
        );
    }

    public function downloadPdf($id)
    {
        $inquiry = VolunteerInquiry::findOrFail($id);

        $pdf = Pdf::loadView('pdf.volunteer-inquiry', [
            'inquiry' => $inquiry,
            'aadharFront' => $this->imageDataUri(
                'local',
                $inquiry->aadhar_front_path ?: $inquiry->aadhar_card_path
            ),
            'aadharBack' => $this->imageDataUri('local', $inquiry->aadhar_back_path),
            'profilePhoto' => $this->imageDataUri('local', $inquiry->image_path)
                ?: $this->imageDataUri('public', $inquiry->image_path),
            'panImage' => $this->imageDataUri('local', $inquiry->pan_card_path),
        ])->setOptions(['isRemoteEnabled' => false]);

        return $pdf->download('volunteer-registration-' . $inquiry->id . '.pdf');
    }

    public function destroy($id)
    {
        $inquiry = VolunteerInquiry::findOrFail($id);

        foreach (array_unique(array_filter([
            $inquiry->aadhar_card_path,
            $inquiry->aadhar_front_path,
            $inquiry->aadhar_back_path,
            $inquiry->pan_card_path,
            $inquiry->image_path,
        ])) as $path) {
            $disk = $path === $inquiry->image_path && !Storage::disk('local')->exists($path)
                ? 'public'
                : 'local';
            Storage::disk($disk)->delete($path);
        }

        $inquiry->delete();

        return redirect()->route('dashboard.volunteer_inquiries')
            ->with('success', 'Volunteer inquiry deleted successfully.');
    }

    private function imageDataUri(string $disk, ?string $path): ?string
    {
        if (!$path || !Storage::disk($disk)->exists($path)) {
            return null;
        }

        $absolutePath = Storage::disk($disk)->path($path);
        $mimeType = mime_content_type($absolutePath);
        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:' . $mimeType . ';base64,' . base64_encode(file_get_contents($absolutePath));
    }
}
