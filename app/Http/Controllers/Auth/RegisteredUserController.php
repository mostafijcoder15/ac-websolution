<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Division;
use App\Models\District;
use App\Models\Thana;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        $divisions = Division::orderBy('name','ASC')->get();

        return Inertia::render('auth/Register',[
            'divisions' => $divisions,
        ]);
    }

    public function generate()
    {
        $num1 = rand(1, 9);
        $num2 = rand(1, 9);

        // store the result in session
        session(['captcha_result' => $num1 + $num2]);

        return response()->json([
            'question' => "$num1 + $num2 = ?"
        ]);
    }



    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {

         $validated = $request->validate([
            'name' => [
                    'required',
                    'string',
                    'max:150',
                    'regex:/^[a-zA-ZÀ-ÖØ-öø-ÿ\' -]+$/u' // Allows letters, spaces, hyphens, and apostrophes
                ],
            'email' => ['nullable', 'email', 'unique:memberships,email'],
            'phone' => ['required', 'unique:memberships,phone', 'regex:/^(\+?[0-9]{11,15})$/'],
            'division_id' => 'required|exists:divisions,id',
            'district_id' => 'required|exists:districts,id',
            'thana_id' => 'required|exists:thanas,id',
            'address' => 'nullable|string|max:500',
            'photo' => 'required|image|max:2048',
            'slug' => 'nullable|string|max:255',
            'captcha_answer' => ['required', function ($attribute, $value, $fail) {
                if ($value != session('captcha_result')) {
                    $fail('Captcha answer is incorrect.');
                }
            }],
        ],[
            'captcha_answer.required' => 'Please complete the captcha',
        ]);


        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $filename = time().'_'.$photo->getClientOriginalName();

            // Ensure the folder exists
            if (!file_exists(public_path('storage/members'))) {
                mkdir(public_path('storage/members'), 0755, true);
            }

            // Move the file to public/storage/members
            $photo->move(public_path('storage/members'), $filename);

            // Save relative path in DB
            $validated['photo'] = 'members/' . $filename;
        }

        $slug = Str::slug($validated['name'], '-');

        // unique slug
        $originalSlug = $slug;
        $counter = 1;
        while (Membership::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }
        $validated['slug'] = $slug;


        Membership::create($validated);

        return redirect()->route('home');
        // return redirect()->route('membership.profile', $member->slug);
    }
}
