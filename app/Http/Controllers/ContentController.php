<?php

namespace App\Http\Controllers;

use App\Models\ContentEntry;
use App\Models\Department;
use App\Models\HospitalSetting;
use App\Support\Hospital;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContentController extends Controller
{
    public const SETTINGS = [
        'name' => 'Hospital name', 'tagline' => 'Hero heading', 'intro' => 'Homepage introduction', 'about' => 'Hospital history',
        'mission' => 'Mission', 'vision' => 'Vision', 'values' => 'Core values', 'address' => 'Address',
        'email' => 'Hospital email', 'phone' => 'Main phone number', 'emergency' => 'Emergency phone number',
        'hours' => 'Opening hours', 'map_url' => 'Map link', 'facebook' => 'Facebook link', 'instagram' => 'Instagram link',
        'booking_days' => 'Booking horizon (days)', 'cancel_hours' => 'Cancellation cutoff (hours)',
        'privacy' => 'Approved privacy policy', 'terms' => 'Approved terms', 'emergency_text' => 'Approved emergency information',
    ];

    public function departments()
    {
        return view('admin.departments', ['departments' => Department::withCount('doctors')->orderBy('name')->get()]);
    }

    public function department(Request $request, ?Department $department = null)
    {
        $department = $department?->exists ? $department : new Department;
        $data = $request->validate(['name' => ['required', 'string', 'max:150', Rule::unique('departments')->ignore($department)],
            'description' => 'required|string|max:6000', 'published' => 'nullable|boolean', 'image' => $this->imageRule()]);
        $this->save($request, $department, $data);

        return back()->with('status', 'Department saved.');
    }

    public function deleteDepartment(Department $department)
    {
        try {
            DB::transaction(function () use ($department) {
                $department->delete();
                Hospital::audit('department.deleted', $department);
            });
        } catch (QueryException $exception) {
            if (! str_starts_with((string) $exception->getCode(), '23')) {
                throw $exception;
            }

            return back()->withErrors(['department' => 'This department is referenced. Unpublish it to take it off the website.']);
        }

        return back()->with('status', 'Department removed.');
    }

    public function settings()
    {
        return view('admin.settings', ['settings' => Hospital::settings(), 'labels' => self::SETTINGS]);
    }

    public function updateSettings(Request $request)
    {
        $rules = array_fill_keys(array_keys(self::SETTINGS), 'nullable|string|max:12000');
        $rules['name'] = 'required|string|max:120';
        $rules['email'] = 'nullable|email|max:190';
        $rules['booking_days'] = 'required|integer|between:1,365';
        $rules['cancel_hours'] = 'required|integer|between:0,168';
        foreach (['map_url', 'facebook', 'instagram'] as $link) {
            $rules[$link] = 'nullable|url:https|max:1000';
        }
        foreach (['logo', 'hero_image'] as $image) {
            $rules[$image] = $this->imageRule();
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($request, $data) {
            foreach ($data as $key => $value) {
                HospitalSetting::updateOrCreate(['key' => $key], ['value' => $request->hasFile($key) ? $value->store('branding', 'public') : $value]);
            }
            Hospital::audit('settings.updated', HospitalSetting::where('key', 'name')->firstOrFail());
        });

        return back()->with('status', 'Website settings updated.');
    }

    public function content()
    {
        return view('admin.content', ['entries' => ContentEntry::orderBy('type')->latest()->paginate(15)]);
    }

    public function entry(Request $request, ?ContentEntry $entry = null)
    {
        $entry = $entry?->exists ? $entry : new ContentEntry;
        $data = $request->validate(['type' => 'required|in:service,gallery,testimonial,faq',
            'title' => 'required|string|max:200', 'body' => 'nullable|string|max:6000', 'image' => $this->imageRule(), 'published' => 'nullable|boolean']);
        $this->save($request, $entry, $data);

        return back()->with('status', 'Content saved.');
    }

    public function deleteEntry(ContentEntry $entry)
    {
        DB::transaction(function () use ($entry) {
            $entry->delete();
            Hospital::audit('content.deleted', $entry);
        });

        return back()->with('status', 'Content removed.');
    }

    private function save(Request $request, Department|ContentEntry $model, array $data): void
    {
        unset($data['image']);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('branding', 'public');
            abort_unless($data['image'], 500);
        }
        $data['published'] = $request->boolean('published');
        DB::transaction(function () use ($model, $data) {
            $model->fill($data)->save();
            Hospital::audit('website.content_saved', $model);
        });
    }

    private function imageRule(): string
    {
        return 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096|dimensions:max_width=6000,max_height=6000';
    }
}
