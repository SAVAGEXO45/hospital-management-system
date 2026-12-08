<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\ContentEntry;
use App\Models\Department;
use App\Models\Doctor;
use App\Support\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WebsiteController extends Controller
{
    public function home()
    {
        return view('website.home', [
            'settings' => Hospital::settings(), 'departments' => Department::where('published', true)->orderBy('name')->limit(6)->get(),
            'doctors' => $this->publicDoctors()->limit(3)->get(), 'services' => $this->entries('service')->limit(3)->get(),
            'testimonials' => $this->entries('testimonial')->limit(3)->get(), 'gallery' => $this->entries('gallery')->limit(3)->get(),
        ]);
    }

    public function page(Request $request, string $page)
    {
        $settings = Hospital::settings();
        $data = match ($page) {
            'departments' => ['rows' => Department::where('published', true)->orderBy('name')->paginate(12)],
            'doctors' => ['rows' => $this->publicDoctors()->when($request->integer('department'), fn ($query, $id) => $query->where('department_id', $id))
                ->paginate(12)->withQueryString(), 'departments' => Department::where('published', true)->orderBy('name')->get()],
            'about' => ['rows' => $this->entries('gallery')->get(), 'doctors' => $this->publicDoctors()->limit(3)->get()],
            'services' => ['rows' => $this->entries('service')->paginate(12)],
            'faq' => ['rows' => $this->entries('faq')->get()],
            'contact', 'privacy', 'terms', 'emergency' => [],
            default => abort(404),
        };

        return view('website.page', compact('settings', 'page') + $data);
    }

    public function doctor(Doctor $doctor)
    {
        $doctor = $this->publicDoctors()->with('schedules')->findOrFail($doctor->id);

        return view('website.doctor', compact('doctor'));
    }

    public function contact(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'email' => 'required|email|max:190',
            'message' => 'required|string|max:3000']);
        ContactMessage::create($data);

        return back()->with('status', 'Your message was received.');
    }

    public function image(string $file)
    {
        $disk = Storage::disk('public');
        $path = 'branding/'.$file;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=86400']);
    }

    private function publicDoctors()
    {
        return Doctor::with('user', 'department')->where('published', true)
            ->whereHas('user', fn ($query) => $query->where('active', true))
            ->whereHas('department', fn ($query) => $query->where('published', true))->orderBy('id');
    }

    private function entries(string $type)
    {
        return ContentEntry::where('type', $type)->where('published', true)->orderBy('id');
    }
}
