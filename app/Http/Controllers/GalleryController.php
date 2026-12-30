<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Photo;
use App\Support\ImageStore;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        return view('pages.gallery', [
            'albums' => Album::visibleTo($request->user())->has('photos')->with('cover')->withCount('photos')->latest()->paginate(12),
        ]);
    }

    public function show(Request $request, Album $album)
    {
        abort_unless($album->isVisibleTo($request->user()), 404);

        return view('pages.album', ['album' => $album->load('photos')]);
    }

    public function photo(Request $request, Photo $photo)
    {
        abort_unless($photo->album->isVisibleTo($request->user()), 404);

        return ImageStore::response($photo->path);
    }
}
