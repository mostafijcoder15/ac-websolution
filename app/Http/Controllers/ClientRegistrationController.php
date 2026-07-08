<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClientRegistrationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $query = Client::query();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->orWhere('name', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->client_type) {
            $query->where('client_type', $request->client_type);
        }

        $clientList = $query->where('status', 1)->orderBy('name','asc')
            ->paginate(20)
            ->through(function ($client) {
                return [
                    'id' => $client->id,
                    'name' => $client->name,
                    'attention' => $client->attention ?? '',
                    'email' => $client->email,
                    'phone' => $client->phone ?? '',
                    'client_type' => $client->client_type ?? '',
                    'address' => $client->address ?? '',
                    'status' => $client->status,
                ];
            })
            ->withQueryString();

        return Inertia::render('client/ClientList',[
            'clientList' => $clientList,
            'filters' => $request->only(['search', 'client_type']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('client/AddClient');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                  => 'required|string|max:255',
            'attention'             => 'nullable|string|max:255',
            'email'                 => 'nullable|email|unique:clients,email',
            'phone'                 => 'nullable|string|max:20',
            'client_type'           => 'required|in:Local,International',
            'address'               => 'required|string',
        ]);

        Client::create($validated);

        return redirect()->route('client')
            ->with('success', 'Client created successfully!');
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
        $client = Client::find($id);
        return Inertia::render('client/EditClient',[
            'client' => $client,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $client = Client::find($id);

        $validated = $request->validate([
            'name'                  => 'required|string|max:255',
            'attention'             => 'nullable|string|max:255',
            'email'                 => 'nullable|email|unique:clients,email,' . $id,
            'phone'                 => 'nullable|string|max:20',
            'client_type'           => 'required|in:Local,International',
            'address'               => 'required|string',
        ]);

        // Update user
        $client->update($validated);

        return redirect()->route('client')
            ->with('success', 'Client updated successfully!');
    }



    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $client = Client::find($id);

        $client->delete();

        return to_route('client');
    }
}
