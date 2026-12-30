<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\AuditLog;
use App\Models\Photo;
use App\Support\ImageStore;
use Illuminate\Http\Request;

class AlbumController extends Controller
{
    public function index()
    {
        return view('admin.albums.index', ['albums' => Album::with('cover')->withCount('photos')->latest()->paginate(20)]);
    }

    public function create()
    {
        return view('admin.albums.form', ['album' => new Album(['visibility' => 'members'])]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Album);
    }

    public function edit(Album $album)
    {
        return view('admin.albums.form', ['album' => $album->load('photos')]);
    }

    public function update(Request $request, Album $album)
    {
        return $this->save($request, $album);
    }

    public function destroy(Album $album)
    {
        $paths = $album->photos->pluck('path');
        $album->delete();
        $paths->each(fn ($path) => ImageStore::delete($path));
        AuditLog::record("Slettet albumet «{$album->title}»");

        return redirect()->route('admin.albums.index')->with('status', 'Albumet er slettet.');
    }

    public function destroyPhoto(Photo $photo)
    {
        $photo->delete();
        ImageStore::delete($photo->path);
        AuditLog::record("Slettet et bilde fra «{$photo->album->title}»");

        return back()->with('status', 'Bildet er slettet.');
    }

    private function save(Request $request, Album $album)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', 'in:public,members'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['required', ...array_slice(ImageStore::RULES, 1)],
        ]);
        unset($data['photos']);
        $album->fill($data)->save();
        foreach ($request->file('photos', []) as $file) {
            $album->photos()->create(['path' => ImageStore::save($file, 'gallery')]);
        }
        AuditLog::record("Lagret albumet «{$album->title}»");

        return redirect()->route('admin.albums.edit', $album)->with('status', 'Albumet er lagret.');
    }
}
