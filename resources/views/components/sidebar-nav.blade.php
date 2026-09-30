@props(['active' => null, 'items' => []])

<nav class="flex flex-col gap-1">
    @foreach($items as $item)
        @php($isActive = $active === $item['key'])
        <a href="{{ $item['route'] }}"
           class="nav-item {{ $isActive ? 'nav-item-active' : '' }}">
            <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
            <span>{{ $item['label'] }}</span>
            @if(!empty($item['badge']))
                <span class="ml-auto rounded-md bg-slate-200 px-1.5 py-0.5 text-xs font-semibold text-slate-600">
                    {{ $item['badge'] }}
                </span>
            @endif
        </a>
    @endforeach
</nav>
