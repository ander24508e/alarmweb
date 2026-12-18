<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Models\ContentItem;
use App\Models\SiteSetting;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'settings' => SiteSetting::current(),
            'publishedCount' => ContentItem::query()->published()->count(),
            'draftCount' => ContentItem::query()->where('status', 'draft')->count(),
            'upcomingTrainings' => ContentItem::query()->ofType(ContentType::Trainings)->published()
                ->whereNotNull('starts_at')->where('starts_at', '>=', now())->orderBy('starts_at')->take(5)->get(),
            'recentItems' => ContentItem::query()->latest('updated_at')->take(6)->get(),
        ]);
    }
}
