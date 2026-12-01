<li>
    <div class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="size-3 shrink-0 rounded-full" style="background-color: {{ $category->color ?? '#94a3b8' }}" aria-hidden="true"></span>
            <span class="truncate text-sm font-medium text-slate-800">{{ $category->name }}</span>
            @if ($category->is_default)
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-500">Implicită</span>
            @endif
        </div>
        <a href="{{ route('categories.edit', $category) }}" class="shrink-0 text-sm font-medium text-indigo-700 hover:text-indigo-900">Editează</a>
    </div>
    @if ($category->children->isNotEmpty())
        <ul class="ml-6 mt-3 space-y-2 border-l border-slate-200 pl-4">
            @foreach ($category->children as $child)
                @include('categories.item', ['category' => $child])
            @endforeach
        </ul>
    @endif
</li>
