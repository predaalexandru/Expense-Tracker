<section class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
    <form method="POST" action="{{ $category ? route('categories.update', $category) : route('categories.store') }}" class="space-y-5">
        @csrf
        @if ($category)
            @method('PUT')
        @endif

        <x-auth-field label="Numele categoriei" name="name" :value="old('name', $category?->name)" error-bag="default" required />

        @if ($category)
            <div class="space-y-2">
                <span class="block text-sm font-medium text-slate-700">Tip</span>
                <p class="text-sm text-slate-600">{{ $category->category_type->label() }} (nu poate fi schimbat după creare)</p>
            </div>
        @else
            <div class="space-y-2">
                <label for="category_type" class="block text-sm font-medium text-slate-700">Tipul categoriei</label>
                <select id="category_type" name="category_type" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                    @foreach ($categoryTypes as $categoryType)
                        <option value="{{ $categoryType->value }}" @selected(old('category_type', 'expense') === $categoryType->value)>{{ $categoryType->label() }}</option>
                    @endforeach
                </select>
                @error('category_type')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
        @endif

        <div class="space-y-2">
            <label for="parent_id" class="block text-sm font-medium text-slate-700">Categorie părinte (opțional)</label>
            <select id="parent_id" name="parent_id" class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                <option value="">Fără părinte</option>
                @foreach ($parents as $parent)
                    @if (! $category || $parent->category_type === $category->category_type)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category?->parent_id) === (string) $parent->id)>{{ $parent->category_type->label() }} · {{ $parent->name }}</option>
                    @endif
                @endforeach
            </select>
            @error('parent_id')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="space-y-2">
                <label for="color" class="block text-sm font-medium text-slate-700">Culoare (hex, opțional)</label>
                <input id="color" name="color" value="{{ old('color', $category?->color) }}" placeholder="#4F46E5" class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                @error('color')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-2">
                <label for="icon" class="block text-sm font-medium text-slate-700">Pictogramă (opțional)</label>
                <input id="icon" name="icon" value="{{ old('icon', $category?->icon) }}" placeholder="tag" class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                @error('icon')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Salvează categoria</button>
            <a href="{{ route('categories.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Anulează</a>
        </div>
    </form>
</section>
