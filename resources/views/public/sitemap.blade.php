<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach ([route('home'), route('about.show'), route('community.page'), route('app.page'), route('training.index'), route('news.index'), route('campaigns.index'), route('gallery.index'), route('transparency.index'), route('faq.index'), route('contact.show'), route('support.show')] as $url)
        <url><loc>{{ $url }}</loc></url>
    @endforeach
    @foreach ($items as $item)
        @php($url = match ($item->type) { 'news' => route('news.show', $item->slug), 'campaigns' => route('campaigns.show', $item->slug), 'trainings' => route('training.show', $item->slug), 'services' => route('services.show', $item->slug), 'pages' => route('pages.show', $item->slug), default => route('home') })
        <url><loc>{{ $url }}</loc><lastmod>{{ $item->updated_at->toAtomString() }}</lastmod></url>
    @endforeach
</urlset>
