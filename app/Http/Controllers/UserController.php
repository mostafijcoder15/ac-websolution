<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;


class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('users/UserList', [
            'users' => User::all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('users/UserCreate');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                  => 'required|string|max:255',
            'email'                 => 'required|email|unique:users,email',
            'phone'                 => 'required|string|max:20',
            'user_type'             => 'required|in:1,2',
            'password'              => 'required|min:6|confirmed',
            'address'               => 'required|string',
            'photo'                 => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $filename = time().'_'.$photo->getClientOriginalName();

            // Ensure the folder exists
            if (!file_exists(public_path('storage/users'))) {
                mkdir(public_path('storage/users'), 0755, true);
            }

            // Move the file to public/storage/users
            $photo->move(public_path('storage/users'), $filename);

            // Save relative path in DB
            $validated['photo'] = 'users/' . $filename;
        }

        $validated['password'] = Hash::make($validated['password']);

        User::create($validated);


        return redirect()->route('users')
            ->with('success', 'User created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = User::find($id);
        return Inertia::render('users/UserEdit',[
            'user' => $user,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::find($id);

        $validated = $request->validate([
            'name'                  => 'required|string|max:255',
            'email'                 => 'required|email|unique:users,email,' . $id,
            'phone'                 => 'required|string|max:20',
            'user_type'             => 'required|in:1,2',
            'address'               => 'required|string',
            'photo'                 => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);



        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $filename = time().'_'.$photo->getClientOriginalName();

            // Ensure folder exists
            if (!file_exists(public_path('storage/users'))) {
                mkdir(public_path('storage/users'), 0755, true);
            }

            // Delete old photo if exists
            if ($user->photo && file_exists(public_path('storage/' . $user->photo))) {
                unlink(public_path('storage/' . $user->photo));
            }

            // Move new file
            $photo->move(public_path('storage/users'), $filename);

            // Update validated array
            $validated['photo'] = 'users/' . $filename;
        }


        // Update user
        $user->update($validated);

        return redirect()->route('users')
            ->with('success', 'User updated successfully!');

    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $user->status = $user->status == 1 ? 0 : 1;
        $user->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = User::find($id);
        if ($user->photo) {
            $filePath = public_path('storage/' . $user->photo);

            if (file_exists($filePath)) {
                unlink($filePath); // delete the file
            }
        }
        
        $user->delete();

        return to_route('users');
    }

    public function changePassword(){
        return Inertia::render('change_password/ChangePassword');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();
        $user->password = Hash::make($request->password);
        $user->save();

        return back()->with('success', 'Password updated successfully.');
    }
}
