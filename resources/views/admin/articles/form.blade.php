<x-admin :title="$article->exists ? 'Rediger artikkel' : 'Ny artikkel'">
    <form method="post" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" enctype="multipart/form-data" class="panel">@csrf @if ($article->exists)@method('put')@endif
        <x-field name="title" label="Tittel" :value="$article->title" required maxlength="200" dir="auto" />
        <x-field name="excerpt" label="Ingress" :value="$article->excerpt" rows="2" maxlength="300" dir="auto" help="En kort innledning som vises i listen." />
        <x-field name="body" label="Tekst" :value="$article->body" rows="16" required dir="auto" help="Tom linje gir nytt avsnitt. ## foran en linje gir mellomtittel. **tekst** gir fet skrift." />
        <x-field name="image" label="Bilde" type="file" accept="image/jpeg,image/png,image/webp" />
        @if ($article->image_path)<label class="check"><input type="checkbox" name="remove_image" value="1"> Fjern bildet</label>@endif
        <x-select name="visibility" label="Synlig for" :options="['public' => 'Alle', 'members' => 'Bare medlemmer']" :value="$article->visibility" />
        <p class="actions"><button class="btn" name="action" value="publish">{{ $article->published_at ? 'Lagre' : 'Publiser' }}</button> <button class="btn quiet" name="action" value="draft">{{ $article->published_at ? 'Avpubliser' : 'Lagre utkast' }}</button></p></form></x-admin>
