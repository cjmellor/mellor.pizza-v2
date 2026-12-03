{{-- Keep "<" and "?xml" split: with short_open_tag on, PHP reads a literal "<?xml" as an open tag and the view fails to compile. --}}
{!! '<' . '?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach (App\Seo\Seo::publicRouteNames() as $name)
        <url>
            <loc>{{ App\Seo\Seo::url(route($name, absolute: false)) }}</loc>
            @if ($lastModified = App\Seo\Seo::lastModified($name))
                <lastmod>{{ $lastModified }}</lastmod>
            @endif
        </url>
    @endforeach

    @foreach (App\Articles\Article::published() as $article)
        <url>
            <loc>{{ $article->url() }}</loc>
            <lastmod>{{ $article->updatedAt->toIso8601String() }}</lastmod>
        </url>
    @endforeach
</urlset>
