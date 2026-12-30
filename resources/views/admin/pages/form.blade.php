<x-admin :title="'Rediger: '.$page->title()"><form method="post" action="{{ route('admin.pages.update', $page->slug) }}" class="panel">@csrf @method('put')
    <x-field name="body" label="Tekst" :value="$page->body" rows="24" required dir="auto" help="Tom linje gir nytt avsnitt. ## foran en linje gir mellomtittel. - foran en linje gir punktliste." />
    <button class="btn">Lagre siden</button></form></x-admin>
