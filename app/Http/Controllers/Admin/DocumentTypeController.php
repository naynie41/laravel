<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentTypeController extends Controller
{
    public function index(): Response
    {
        $documentTypes = DocumentType::orderBy('display_order')->paginate(15);
        return Inertia::render('Admin/Config/DocumentTypes/Index', ['documentTypes' => $documentTypes]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Config/DocumentTypes/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        DocumentType::create($request->validate(['name' => 'required', 'slug' => 'required|unique:document_types,slug', 'category' => 'nullable', 'is_active' => 'boolean', 'display_order' => 'nullable|integer']));
        return redirect()->route('admin.config.document-types.index')->with('success', 'Created.');
    }

    public function show(DocumentType $documentType): Response
    {
        return Inertia::render('Admin/Config/DocumentTypes/Show', ['documentType' => $documentType]);
    }

    public function edit(DocumentType $documentType): Response
    {
        return Inertia::render('Admin/Config/DocumentTypes/Edit', ['documentType' => $documentType]);
    }

    public function update(Request $request, DocumentType $documentType): RedirectResponse
    {
        $documentType->update($request->validate(['name' => 'required', 'slug' => 'required|unique:document_types,slug,' . $documentType->id, 'category' => 'nullable', 'is_active' => 'boolean', 'display_order' => 'nullable|integer']));
        return redirect()->route('admin.config.document-types.index')->with('success', 'Updated.');
    }

    public function destroy(DocumentType $documentType): RedirectResponse
    {
        $documentType->delete();
        return redirect()->route('admin.config.document-types.index')->with('success', 'Deleted.');
    }
}
