<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Store;
use App\Models\Region;

class StoreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $stores = Store::with('region')->paginate(10);
        $regions = Region::all();
        $ftpSources = \App\Models\FtpSource::all(); // Add this line
        return view('admin.settings.stores.index', compact('stores', 'regions', 'ftpSources'));
    }

    public function create()
    {
        $regions = Region::all();
        $ftpSources = \App\Models\FtpSource::all(); // Add this line
        return view('admin.settings.stores.create', compact('regions', 'ftpSources'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'nullable|url|max:255',
            'contact_email' => 'nullable|email|max:255',
            'marketing_email' => 'nullable|email|max:255',
            // 'region_id' => 'nullable|exists:data_regions,id',
            // 'ftp_source_id' => 'nullable|exists:ftp_sources,id',
        ]);

        // Store is created with auto-generated API credentials
        $plainSecret = Store::generateApiSecret();

        $store = Store::create(array_merge($validated, [
            'api_secret' => $plainSecret
        ]));

        $store->load('region');

        // Return the plain secret ONLY ONCE during creation
        $responseData = [
            'success' => true,
            'message' => 'Store created successfully. Please save these API credentials as the secret will not be shown again.',
            'store' => $store,
            'api_credentials' => [
                'api_key' => $store->api_key,
                'api_secret' => $plainSecret, // Only shown once!
                'usage' => 'Add these headers to your API requests: X-API-Key and X-API-Secret'
            ]
        ];

        if ($request->expectsJson()) {
            return response()->json($responseData);
        }

        return redirect()->route('admin.stores.index')
            ->with('success', 'Store created successfully.')
            ->with('api_credentials', [
                'api_key' => $store->api_key,
                'api_secret' => $plainSecret
            ]);
    }

    public function edit(Store $store)
    {
        $regions = Region::all();
        $ftpSources = \App\Models\FtpSource::all(); // Add this line
        return view('admin.settings.stores.edit', compact('store', 'regions', 'ftpSources'));
    }

    public function update(Request $request, Store $store)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'nullable|url|max:255',
            'contact_email' => 'nullable|email|max:255',
            'marketing_email' => 'nullable|email|max:255',
            // 'region_id' => 'nullable|exists:data_regions,id',
            // 'ftp_source_id' => 'nullable|exists:ftp_sources,id',
            'api_active' => 'nullable|boolean',
        ]);

        $store->update($validated);
        $store->load('region');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Store updated successfully.',
                'store' => $store
            ]);
        }

        return redirect()->route('admin.stores.index')->with('success', 'Store updated successfully.');
    }

    public function destroy(Store $store)
    {
        $store->delete();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Store deleted successfully.',
            ]);
        }

        return redirect()->route('admin.stores.index')->with('success', 'Store deleted successfully.');
    }

    /**
     * Regenerate API credentials for a store
     */
    public function regenerateCredentials(Store $store)
    {
        $credentials = $store->regenerateCredentials();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'API credentials regenerated successfully. Please save these as the secret will not be shown again.',
                'api_credentials' => $credentials
            ]);
        }

        return redirect()->route('admin.stores.index')
            ->with('success', 'API credentials regenerated successfully.')
            ->with('api_credentials', $credentials);
    }

    /**
     * Toggle API active status
     */
    public function toggleApiStatus(Store $store)
    {
        $store->api_active = !$store->api_active;
        $store->save();

        $message = $store->api_active ? 'API access enabled.' : 'API access disabled.';

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'api_active' => $store->api_active
            ]);
        }

        return redirect()->route('admin.stores.index')->with('success', $message);
    }

    public function showCredentials(Store $store)
    {
        // FOR DEVELOPMENT ONLY - Shows plain secret
        $includeSecret = true; // Set to false in production!

        $data = [
            'api_key' => $store->api_key,
            'api_active' => $store->api_active,
            'api_key_last_used' => $store->api_key_last_used ? $store->api_key_last_used->format('Y-m-d H:i:s') : 'Never',
        ];

        if ($includeSecret) {
            $data['api_secret'] = $store->api_secret_plain; // Use accessor for plain text
            $data['warning'] = 'WARNING: API Secret is visible only in development. Never expose in production!';
        } else {
            $data['note'] = 'API secret cannot be retrieved. Regenerate if lost.';
        }

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }
}
