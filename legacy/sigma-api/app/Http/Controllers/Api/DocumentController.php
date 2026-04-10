<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::with(['asset.category', 'uploader']);

        if ($request->filled('asset_id'))  $query->where('asset_id', $request->asset_id);
        if ($request->filled('category'))  $query->where('category', $request->category);
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('title', 'like', "%$s%")->orWhere('tags', 'like', "%$s%"));
        }

        return response()->json($query->orderByDesc('created_at')->paginate(20));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'    => 'required|string|max:255',
            'category' => 'nullable|string',
            'asset_id' => 'nullable|exists:assets,id',
            'file'     => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,png|max:20480',
            'description' => 'nullable|string',
            'tags'     => 'nullable|string',
        ]);

        $file = $request->file('file');
        $path = $file->store('documents', 'public');

        $doc = Document::create([
            'title'       => $request->title,
            'category'    => $request->category,
            'asset_id'    => $request->asset_id,
            'file_path'   => $path,
            'file_name'   => $file->getClientOriginalName(),
            'file_size'   => $file->getSize(),
            'mime_type'   => $file->getMimeType(),
            'description' => $request->description,
            'tags'        => $request->tags,
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json($doc->load(['asset', 'uploader']), 201);
    }

    public function show(Document $document)
    {
        return response()->json($document->load(['asset', 'uploader']));
    }

    public function destroy(Document $document)
    {
        Storage::disk('public')->delete($document->file_path);
        $document->delete();
        return response()->json(['message' => 'Documento eliminado.']);
    }
}
