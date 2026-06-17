<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Membership;
use App\Models\Division;
use App\Models\District;
use App\Models\Thana;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('auth2/Login');

    }

    public function getHomeDistricts($divisionId)
    {
        return response()->json(
            District::where('division_id', $divisionId)
                ->orderBy('name', 'ASC')
                ->get()
        );
    }

    public function getHomeThanas($districtId)
    {
        return response()->json(
            Thana::where('district_id', $districtId)
                ->orderBy('name', 'ASC')
                ->get()
        );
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
        return Inertia::render('frontend/Profile', [
            'member' => $member
        ]);
    }


    public function searchMemberShip(Request $request){

         $membership = Membership::where('status',1)->where('membership_no', $request->membership_no)->first();

        if ($membership) {
            return redirect()->route('home.profile', $membership->slug);
        }

        return back()->with('error', 'No membership found');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
