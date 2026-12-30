<x-admin :title="$album->exists ? 'Rediger album' : 'Nytt album'">
    <form method="post" action="{{ $album->exists ? route('admin.albums.update', $album) : route('admin.albums.store') }}" enctype="multipart/form-data" class="panel">@csrf @if ($album->exists)@method('put')@endif
        <x-field name="title" label="Tittel" :value="$album->title" required maxlength="200" />
        <x-field name="description" label="Beskrivelse" :value="$album->description" rows="3" />
        <div class="field"><label for="photos">Legg til bilder</label><input id="photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="photos-help"><small id="photos-help">Opptil 10 bilder om gangen, maks 8 MB hver.</small></div>
        <x-select name="visibility" label="Synlig for" :options="['members' => 'Bare medlemmer', 'public' => 'Alle']" :value="$album->visibility" help="Be om samtykke fra dem som er på bildene før du viser dem til alle. For barn må foreldrene samtykke." />
        <button class="btn">Lagre album</button></form>
    @if ($album->exists && $album->photos->isNotEmpty())<h2>Bilder</h2><div class="photos">@foreach ($album->photos as $p)<div><img src="{{ route('photo', $p) }}" alt="Bilde {{ $loop->iteration }}" loading="lazy"><form method="post" action="{{ route('admin.photos.destroy', $p) }}" data-confirm="Slette bildet?">@csrf @method('delete')<button class="link red">Slett</button></form></div>@endforeach</div>@endif</x-admin>
