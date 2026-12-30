<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\AuditLog;
use App\Support\ImageStore;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index()
    {
        return view('admin.articles.index', ['articles' => Article::with('author')->latest()->paginate(20)]);
    }

    public function create()
    {
        return view('admin.articles.form', ['article' => new Article(['visibility' => 'public'])]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Article);
    }

    public function edit(Article $article)
    {
        return view('admin.articles.form', compact('article'));
    }

    public function update(Request $request, Article $article)
    {
        return $this->save($request, $article);
    }

    public function destroy(Article $article)
    {
        $article->delete();
        AuditLog::record("Slettet artikkelen «{$article->title}»");
        ImageStore::delete($article->image_path);

        return redirect()->route('admin.articles.index')->with('status', 'Artikkelen er slettet.');
    }

    private function save(Request $request, Article $article)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:100000'],
            'visibility' => ['required', 'in:public,members'],
            'action' => ['required', 'in:draft,publish'],
            'image' => ImageStore::RULES,
        ]);
        $old = $article->image_path;
        $article->fill(collect($data)->only(['title', 'excerpt', 'body', 'visibility'])->all());

        if (! $article->exists) {
            // Adressen settes én gang, så delte lenker virker selv om tittelen endres.
            $article->slug = Article::uniqueSlug($data['title']);
            $article->user_id = $request->user()->id;
        }
        $article->published_at = $data['action'] === 'publish' ? ($article->published_at ?? now()) : null;

        if ($request->hasFile('image')) {
            $article->image_path = ImageStore::save($request->file('image'), 'articles');
        } elseif ($request->boolean('remove_image')) {
            $article->image_path = null;
        }
        $article->save();
        if ($old !== $article->image_path) {
            ImageStore::delete($old);
        }
        AuditLog::record(($article->published_at ? 'Publiserte' : 'Lagret utkast til')." artikkelen «{$article->title}»");

        return redirect()->route('admin.articles.index')
            ->with('status', $article->published_at ? 'Artikkelen er publisert.' : 'Utkastet er lagret.');
    }
}
