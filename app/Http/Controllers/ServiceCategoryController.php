<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ServiceCategory;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class ServiceCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     public function index()
    {
        $serviceCategoryData = ServiceCategory::orderBy('name', 'ASC')->paginate(40);
        return Inertia::render('services/ServiceCategoryList', [
            'serviceCategoryData' => $serviceCategoryData,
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
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
        ]);

        ServiceCategory::create($validated);

        return redirect()->route('service_category')
            ->with('success', 'Service category created successfully!');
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
        $service = ServiceCategory::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $service->update([
            'name' => $validated['name'],
        ]);

        return redirect()->back()->with('success', 'Service category updated successfully.');
    }

    public function serviceStatus($id)
    {
        $category = ServiceCategory::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $category->status = $category->status == 1 ? 0 : 1;
        $category->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $service = ServiceCategory::find($id);

        $service->delete();

        return to_route('service_category');
    }
}
