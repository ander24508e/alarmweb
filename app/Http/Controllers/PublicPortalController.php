<?php

namespace App\Http\Controllers;

use App\Enums\ContentType;
use App\Models\ContentItem;
use App\Models\PageSection;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function servicesIndex(): View
    {
        return $this->listing('services');
    }

    public function service(string $slug): View
    {
        return $this->show('services', $slug);
    }

    public function trainingsIndex(): View
    {
        return $this->listing('trainings');
    }

    public function training(string $slug): View
    {
        return $this->show('trainings', $slug);
    }

    public function newsIndex(): View
    {
        return $this->listing('news');
    }

    public function newsItem(string $slug): View
    {
        return $this->show('news', $slug);
    }

    public function campaignsIndex(): View
    {
        return $this->listing('campaigns');
    }

    public function campaign(string $slug): View
    {
        return $this->show('campaigns', $slug);
    }

    public function galleryIndex(): View
    {
        return $this->listing('gallery');
    }

    public function faqIndex(): View
    {
        return $this->listing('faqs');
    }

    public function about(): View
    {
        return $this->page('nosotros');
    }

    public function community(): View
    {
        return $this->page('alarmas-comunitarias');
    }

    public function alertaGlobal(): View
    {
        return $this->page('alerta-global');
    }

    public function home(): View
    {
        return view('public.home', [
            'settings' => SiteSetting::current(),
            'sections' => PageSection::query()->where('is_visible', true)->orderBy('position')->get(),
            'banners' => $this->published(ContentType::Banners)->orderBy('sort_order')->take(5)->get(),
            'services' => $this->published(ContentType::Services)->where('slug', 'alarmas-comunitarias')->orderBy('sort_order')->take(1)->get(),
            'trainings' => $this->published(ContentType::Trainings)->whereNotNull('starts_at')->where('starts_at', '>=', now())->orderBy('starts_at')->take(3)->get(),
            'campaigns' => $this->published(ContentType::Campaigns)->orderByDesc('is_featured')->orderByDesc('published_at')->take(3)->get(),
            'news' => $this->published(ContentType::News)->orderByDesc('is_featured')->orderByDesc('published_at')->take(3)->get(),
            'gallery' => $this->published(ContentType::Gallery)->orderBy('sort_order')->orderByDesc('published_at')->take(6)->get(),
            'documents' => $this->published(ContentType::Documents)->orderByDesc('published_at')->take(3)->get(),
        ]);
    }

    public function listing(string $type): View
    {
        $contentType = ContentType::tryFrom($type);
        abort_unless($contentType, 404);

        $view = match ($contentType) {
            ContentType::Faqs => 'public.faqs',
            ContentType::Gallery => 'public.gallery',
            default => 'public.listing',
        };

        $query = $this->published($contentType);

        if ($contentType === ContentType::Services) {
            $query->where('slug', 'alarmas-comunitarias');
        }

        $items = $query
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->paginate($contentType === ContentType::Faqs ? 50 : 9)
            ->withQueryString();

        $faqSchema = null;
        if ($contentType === ContentType::Faqs && $items->isNotEmpty()) {
            $faqSchema = json_encode([
                chr(64).'context' => 'https://schema.org',
                chr(64).'type' => 'FAQPage',
                'mainEntity' => $items->getCollection()->map(fn (ContentItem $item): array => [
                    chr(64).'type' => 'Question',
                    'name' => $item->title,
                    'acceptedAnswer' => [
                        chr(64).'type' => 'Answer',
                        'text' => $item->body ?: $item->excerpt,
                    ],
                ])->values()->all(),
            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
        }

        return view($view, [
            'settings' => SiteSetting::current(),
            'contentType' => $contentType,
            'items' => $items,
            'faqSchema' => $faqSchema,
        ]);
    }

    public function page(string $slug): View
    {
        $page = $this->published(ContentType::Pages)->where('slug', $slug)->firstOrFail();

        return view('public.page', [
            'settings' => SiteSetting::current(),
            'item' => $page,
        ]);
    }

    public function show(string $type, string $slug): View
    {
        $contentType = ContentType::tryFrom($type);
        abort_unless(in_array($contentType, [ContentType::Services, ContentType::News, ContentType::Campaigns, ContentType::Trainings], true), 404);

        if ($contentType === ContentType::Services) {
            abort_unless($slug === 'alarmas-comunitarias', 404);
        }

        $item = $this->published($contentType)->where('slug', $slug)->firstOrFail();

        return view('public.content-detail', [
            'settings' => SiteSetting::current(),
            'item' => $item,
            'contentType' => $contentType,
        ]);
    }

    public function contact(): View
    {
        return view('public.contact', ['settings' => SiteSetting::current()]);
    }

    public function transparency(): View
    {
        $page = $this->published(ContentType::Pages)->where('slug', 'transparencia')->first();

        return view('public.transparency', [
            'settings' => SiteSetting::current(),
            'page' => $page,
            'items' => $this->published(ContentType::Documents)->orderByDesc('published_at')->paginate(12),
        ]);
    }

    public function preregistration(): Response
    {
        $settings = SiteSetting::current();

        abort_unless($settings->preregistration_url, 404);

        return redirect()->away($settings->preregistration_url);
    }

    public function sitemap(): Response
    {
        $settings = SiteSetting::current();
        $items = ContentItem::query()->published()->whereIn('type', [
            ContentType::News->value,
            ContentType::Campaigns->value,
            ContentType::Trainings->value,
            ContentType::Services->value,
            ContentType::Pages->value,
        ])->orderByDesc('updated_at')->get();

        $items = $items->reject(fn (ContentItem $item): bool => in_array($item->slug, [
            'nosotros', 'alarmas-comunitarias', 'alerta-global', 'transparencia',
        ], true));

        $body = view('public.sitemap', compact('settings', 'items'))->render();

        return response('<?xml version="1.0" encoding="UTF-8"?>'.$body, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function published(ContentType $type): Builder
    {
        return ContentItem::query()->ofType($type)->published();
    }
}
