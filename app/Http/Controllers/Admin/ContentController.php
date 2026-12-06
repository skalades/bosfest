<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryPhoto;
use App\Models\NewsPost;
use App\Models\Tournament;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function index(): View
    {
        $tournament = Tournament::current();

        return view('admin.content', [
            'news' => $tournament ? $tournament->newsPosts()->with('author')->get() : collect(),
            'photos' => $tournament ? $tournament->galleryPhotos()->get() : collect(),
        ]);
    }

    public function storeNews(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:5000'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $tournament = Tournament::current();
        if (! $tournament) {
            return back()->withErrors(['title' => 'Turnamen aktif belum tersedia.']);
        }

        $post = NewsPost::create([
            'tournament_id' => $tournament->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'is_public' => $request->boolean('is_public', true),
            'author_id' => $request->user()->id,
        ]);

        $audit->log("Menerbitkan berita: {$post->title}", $request->user(), $tournament, $post);

        return back()->with('toast', 'Pengumuman berhasil diterbitkan.');
    }

    public function destroyNews(Request $request, NewsPost $post, AuditService $audit): RedirectResponse
    {
        $title = $post->title;
        $post->delete();
        $audit->log("Menghapus berita: {$title}", $request->user());

        return back()->with('toast', 'Pengumuman dihapus.');
    }

    public function storeGallery(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'photo_url' => ['nullable', 'url:https', 'max:500'],
            'photo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        if (! $request->hasFile('photo_file') && empty($validated['photo_url'])) {
            return back()->withErrors(['photo_file' => 'Upload file gambar atau isi URL foto HTTPS.']);
        }

        $tournament = Tournament::current();
        if (! $tournament) {
            return back()->withErrors(['title' => 'Turnamen aktif belum tersedia.']);
        }

        $path = $request->hasFile('photo_file')
            ? $request->file('photo_file')->store('gallery', 'public')
            : $validated['photo_url'];

        $photo = GalleryPhoto::create([
            'tournament_id' => $tournament->id,
            'title' => $validated['title'],
            'image_path' => $path,
            'is_public' => $request->boolean('is_public', true),
            'uploaded_by' => $request->user()->id,
        ]);

        $audit->log("Menambahkan foto galeri: {$photo->title}", $request->user(), $tournament, $photo);

        return back()->with('toast', 'Foto galeri berhasil ditambahkan.');
    }

    public function destroyGallery(Request $request, GalleryPhoto $photo, AuditService $audit): RedirectResponse
    {
        $title = $photo->title;
        $imagePath = $photo->image_path;
        $photo->delete();

        if ($imagePath && ! str_starts_with($imagePath, 'http://') && ! str_starts_with($imagePath, 'https://')) {
            Storage::disk('public')->delete($imagePath);
        }

        $audit->log("Menghapus foto galeri: {$title}", $request->user());

        return back()->with('toast', 'Foto galeri dihapus.');
    }
}
