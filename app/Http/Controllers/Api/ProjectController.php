<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    /**
     * GET /api/front/projects
     * Semua project untuk halaman Projects.
     */
    public function index()
    {
        $projects = Project::orderBy('urutan')->get();

        return response()->json([
            'success' => true,
            'data' => $projects,
        ]);
    }

    /**
     * GET /api/front/best-projects
     * Hanya project yang Featured.
     */
    public function featured()
    {
        $projects = Project::where('is_featured', true)
            ->orderBy('urutan')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $projects,
        ]);
    }

    /**
     * GET /api/front/projects/{slug}
     */
    public function showBySlug(string $slug)
    {
        $project = Project::where('slug', $slug)->first();

        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'Project tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $project,
        ]);
    }

    /**
     * GET /api/master/projects
     * Data untuk admin.
     */
    public function adminIndex()
    {
        return response()->json([
            'success' => true,
            'data' => Project::orderBy('urutan')->get(),
        ]);
    }

    /**
     * GET /api/master/projects/{project}
     */
    public function show(Project $project)
    {
        return response()->json([
            'success' => true,
            'data' => $project,
        ]);
    }

    /**
     * POST /api/master/projects
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'url' => 'nullable|url',
            'category' => 'nullable|in:web,mobile',
            'urutan' => 'required|integer',
            'is_featured' => 'nullable|boolean',
            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'gallery' => 'nullable|array|max:6',
            'gallery.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = [
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . Str::random(5),
            'description' => $request->description,
            'url' => $request->url,
            'category' => $request->category ?? 'web',
            'urutan' => $request->urutan,
            'is_featured' => $request->boolean('is_featured'),
        ];

        /*
         * Simpan thumbnail ke:
         *
         * storage/app/public/landing/projects
         *
         * sehingga URL frontend:
         *
         * /storage/landing/projects/nama-file.jpg
         */
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request
                ->file('thumbnail')
                ->store('landing/projects', 'public');
        }

        /*
         * Galeri foto (maks 6), disimpan sebagai array path JSON.
         * Lokasi file: storage/app/public/landing/projects/gallery
         */
        if ($request->hasFile('gallery')) {
            $data['gallery'] = collect($request->file('gallery'))
                ->take(6)
                ->map(fn ($file) => $file->store('landing/projects/gallery', 'public'))
                ->values()
                ->all();
        }

        $project = Project::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Project berhasil ditambahkan',
            'data' => $project,
        ], 201);
    }

    /**
     * PUT /api/master/projects/{project}
     */
    public function update(Request $request, Project $project)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'url' => 'nullable|url',
            'category' => 'nullable|in:web,mobile',
            'urutan' => 'required|integer',
            'is_featured' => 'nullable|boolean',
            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'gallery_count' => 'nullable|integer|min:0|max:6',
            'gallery' => 'nullable|array|max:6',
            'gallery.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = [
            'title' => $request->title,
            'description' => $request->description,
            'url' => $request->url,
            'category' => $request->category ?? $project->category ?? 'web',
            'urutan' => $request->urutan,
            'is_featured' => $request->boolean('is_featured'),
        ];

        /*
         * Kalau upload thumbnail baru,
         * hapus thumbnail lama lalu simpan yang baru.
         */
        if ($request->hasFile('thumbnail')) {
            if ($project->thumbnail) {
                Storage::disk('public')->delete($project->thumbnail);
            }

            $data['thumbnail'] = $request
                ->file('thumbnail')
                ->store('landing/projects', 'public');
        }

        /*
         * Galeri foto (maks 6).
         *
         * Widget di admin (FilePond, allow-multiple) selalu mengirim ULANG
         * seluruh isi galeri saat ini sebagai file (persis seperti pola
         * thumbnail di atas -- FilePond meng-convert item yang sudah ada
         * jadi Blob juga). Jadi setiap kali field "gallery" file dikirim,
         * itu adalah representasi lengkap galeri saat ini -> foto lama
         * diganti seluruhnya dengan set yang dikirim.
         *
         * "gallery_count" dipakai untuk membedakan dua kasus yang sama-sama
         * tidak mengirim file gallery:
         * - field ini TIDAK ADA sama sekali  -> galeri tidak disentuh user,
         *   biarkan data lama tetap ada.
         * - field ini ADA dan bernilai 0     -> user menghapus semua foto
         *   galeri, kosongkan.
         */
        if ($request->hasFile('gallery')) {
            foreach ($project->gallery ?? [] as $oldPath) {
                Storage::disk('public')->delete($oldPath);
            }

            $data['gallery'] = collect($request->file('gallery'))
                ->take(6)
                ->map(fn ($file) => $file->store('landing/projects/gallery', 'public'))
                ->values()
                ->all();
        } elseif ($request->has('gallery_count') && (int) $request->input('gallery_count') === 0) {
            foreach ($project->gallery ?? [] as $oldPath) {
                Storage::disk('public')->delete($oldPath);
            }

            $data['gallery'] = [];
        }

        $project->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Project berhasil diperbarui',
            'data' => $project->fresh(),
        ]);
    }

    /**
     * DELETE /api/master/projects/{project}
     */
    public function destroy(Project $project)
    {
        if ($project->thumbnail) {
            Storage::disk('public')->delete($project->thumbnail);
        }

        foreach ($project->gallery ?? [] as $galleryPath) {
            Storage::disk('public')->delete($galleryPath);
        }

        $project->delete();

        return response()->json([
            'success' => true,
            'message' => 'Project berhasil dihapus',
        ]);
    }
}