<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EbookResource;
use App\Models\Admin\Ebook;
use Illuminate\Http\Request;

class EbookController extends Controller
{
    /**
     * List active ebooks with attached files and pagination.
     */
    public function index(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 15), 50);

        $ebooks = Ebook::query()
            ->where('status', true)
            ->with(['media', 'category'])
            ->paginate($perPage);

        return EbookResource::collection($ebooks);
    }
}
