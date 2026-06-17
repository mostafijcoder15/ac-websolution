<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Service;
use App\Models\ServiceCategory;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories  = ServiceCategory::where('status',1)->orderBy('name', 'ASC')->get();
        $serviceData = Service::with('category')->orderBy('name', 'ASC')->paginate(50);
        return Inertia::render('services/ServiceList', [
            'serviceData'=> $serviceData,
            'categories' => $categories,
        ]);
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
        try {
            $validated = $request->validate([
                'category_id' => 'required',

                'name' => 'required|string|max:255',

                'item_type' => 'required|in:Product,Service',

                'service_type' => 'required|in:Local,International,Provider',

                'billing_cycle' => 'required|in:monthly,yearly,one_time',
            ]);


            Service::create($validated);

            return back(303);

        } catch (\Throwable $e) {
            \Log::error($e->getMessage());
            return response()->json([
                'message' => 'Server error'
            ], 500);
        }

        // return redirect()->back()
        //     ->with('success', 'Service created successfully!');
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
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try{
            $service = Service::findOrFail($id);

            $validated = $request->validate([
                'category_id' => 'required',
                'name' => [
                    'required',
                    'string',
                    'max:255',
                ],
                'item_type' => 'required|in:Product,Service', 
                'service_type' => 'required|in:Local,International,Provider',
                'billing_cycle' => 'required|in:monthly,yearly,one_time',
            ]);

            $service->update($validated);

            return back(303);

        } catch (\Throwable $e) {
            \Log::error($e->getMessage());
            return response()->json([
                'message' => 'Server error'
            ], 500);
        }


        // return redirect()->back()->with('success', 'Service updated successfully.');
    }

    public function serviceStatus($id)
    {
        $service = Service::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $service->status = $service->status == 1 ? 0 : 1;
        $service->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $service = Service::find($id);

        $service->delete();

        return to_route('services');
    }
}
