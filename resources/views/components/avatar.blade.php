@props(['user', 'size' => 64])
@if ($user->photo_path)
    <img class="avatar" src="{{ route('member.photo', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="" width="{{ $size }}" height="{{ $size }}" style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span class="avatar" aria-hidden="true" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ $size / 2.4 }}px">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
