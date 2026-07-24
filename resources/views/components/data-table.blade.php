{{--
  <x-data-table>
    <x-slot:head>
        <th>Nama Desa</th>
        <th>Domain</th>
        <th>Status</th>
        <th class="text-right">Aksi</th>
    </x-slot:head>

    <x-slot:body>
        <tr><td>...</td></tr>
    </x-slot:body>

    <x-slot:footer>
        {{ $tenants->links() }}
    </x-slot:footer>
  </x-data-table>

  Premium data table wrapper with consistent header styling
  (bg-slate-50/50, uppercase tracking-wider), divided rows, and subtle
  hover state (slate-50/80). Wraps the table inside a premium-card with
  unpadded body so headers/footer can have their own padding.

  Props:
    - $title       (string|null)   Optional section title rendered above the table
    - $description (string|null)   Optional helper text below the title
    - $delay       (string|null)   Animation delay class (e.g. 'delay-200')

  Slots:
    - $actions  (named, optional)  Buttons rendered top-right beside the title
    - $head     (named, required)  <th> cells (table headings)
    - $body     (named, required)  <tr> rows (table data)
    - $footer   (named, optional)  Footer area (e.g. pagination)
--}}
@props([
    'title' => null,
    'description' => null,
    'delay' => null,
])

<section {{ $attributes->class([
        'premium-card overflow-hidden p-0 animate-fade-slide-up',
        $delay,
    ]) }}>
    @if ($title || $description || isset($actions))
        <header class="p-6 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white/50">
            <div>
                @if ($title)
                    <h3 class="text-lg font-bold text-slate-800"
                        style="font-family: var(--font-display);">
                        {{ $title }}
                    </h3>
                @endif

                @if ($description)
                    <p class="text-xs font-medium text-slate-500 mt-1">{{ $description }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="flex items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </header>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50/50 text-[10px] uppercase tracking-wider font-bold text-slate-500
                           [&>th]:py-4 [&>th]:px-6 [&>th]:font-semibold">
                    {{ $head }}
                </tr>
            </thead>

            <tbody class="text-sm divide-y divide-slate-100
                          [&>tr]:hover:bg-slate-50/80 [&>tr]:transition-colors
                          [&>tr>td]:py-4 [&>tr>td]:px-6">
                {{ $body }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <footer class="px-6 py-4 border-t border-slate-100 bg-white/50">
            {{ $footer }}
        </footer>
    @endisset
</section>
