<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Membership;
use App\Models\Division;
use App\Models\District;
use App\Models\Thana;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MembershipController extends Controller
{

    public function dashboard(){
        $memberships = Membership::selectRaw('
            COUNT(*) as total_members,
            SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as total_active_members,
            SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as total_inactive_members
        ')->first();

        return Inertia::render('Dashboard', [
            'total_members' => $memberships->total_members,
            'total_active_members' => $memberships->total_active_members,
            'total_inactive_members' => $memberships->total_inactive_members,
        ]);

    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $divisions = Division::orderBy('name','ASC')->get();

        $query = Membership::with(['division', 'district', 'thana']);

        if ($request->filled('name')) $query->where('name', 'like', "%{$request->name}%");
        if ($request->filled('division_id')) $query->where('division_id', $request->division_id);
        if ($request->filled('district_id')) $query->where('district_id', $request->district_id);
        if ($request->filled('thana_id')) $query->where('thana_id', $request->thana_id);
        if ($request->filled('membership_no')) $query->where('membership_no', 'like', "%{$request->membership_no}%");


        $members = $query->orderBy('name', 'ASC')->paginate(10)->withQueryString();

        return Inertia::render('membership/MembershipList', [
            'divisions' => $divisions,
            'members' => $members,
            'filters' => $request->only(['name','division_id','district_id','thana_id','membership_no'])
        ]);
    }

    public function getDistricts($divisionId)
    {
        return response()->json(
            District::where('division_id', $divisionId)
                ->orderBy('name', 'ASC')
                ->get()
        );
    }

    public function getThanas($districtId)
    {
        return response()->json(
            Thana::where('district_id', $districtId)
                ->orderBy('name', 'ASC')
                ->get()
        );
    }

    public function toggleStatus($id)
    {
        $member = Membership::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $member->status = $member->status == 1 ? 0 : 1;
        $member->save();

        return back()->with('success', 'Status updated successfully.');
    }




    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */

    public function show($slug)
    {
        $member = Membership::with('division','district','thana')
                        ->where('slug', $slug)
                        ->firstOrFail();

        return Inertia::render('membership/ViewMembershipProfile', [
            'member' => $member
        ]);

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $editMember = Membership::find($id);
        $divisions = Division::orderBy('name','ASC')->get();

        return Inertia::render('membership/EditMembershipProfile', [
            'member' => $editMember,
            'divisions' => $divisions
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Membership $member, $id)
    {
        $member = Membership::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:memberships,email,' . $id,
            'phone' => 'required|string|max:20',
            'membership_no' => 'required|string|max:50|unique:memberships,membership_no,' . $id,
            'division_id' => 'required|integer',
            'district_id' => 'required|integer',
            'thana_id' => 'required|integer',
            'address' => 'required|string',
            'slug' => 'nullable|string',
            'photo' => 'nullable|image|max:2048',
        ]);

        // Handle photo only if uploaded
        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $filename = time().'_'.$photo->getClientOriginalName();

            // Ensure folder exists
            if (!file_exists(public_path('storage/members'))) {
                mkdir(public_path('storage/members'), 0755, true);
            }

            // Delete old photo if exists
            if ($member->photo && file_exists(public_path('storage/' . $member->photo))) {
                unlink(public_path('storage/' . $member->photo));
            }

            // Move new file
            $photo->move(public_path('storage/members'), $filename);

            // Add only when new photo exists
            $validated['photo'] = 'members/' . $filename;
        } else {
            // Keep old photo
            unset($validated['photo']);
        }

       // Slug generate only if empty
        if (empty($member->slug)) {
            $slug = Str::slug($validated['name'], '-');

            $originalSlug = $slug;
            $counter = 1;
            while (Membership::where('slug', $slug)->where('id', '!=', $member->id)->exists()) {
                $slug = $originalSlug . '-' . $counter++;
            }
            $validated['slug'] = $slug;
        } else {
            unset($validated['slug']); // keep old slug
        }


        $member->update($validated);

        return redirect()->route('membership')
            ->with('success', 'Membership updated successfully!');
    }



    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $member = Membership::find($id);
        $member->delete();
        return to_route('membership');
    }
}
