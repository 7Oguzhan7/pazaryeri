<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBannerRequest;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    public function index(): Response
    {
        $banners = Banner::query()
            ->orderBy('sort')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Banner $banner): array => [
                'id' => $banner->id,
                'title' => $banner->title,
                'image' => $banner->image,
                'url' => $banner->url,
                'sort' => $banner->sort,
                'isActive' => $banner->is_active,
            ])
            ->all();

        return Inertia::render('Admin/Banners/Index', [
            'banners' => $banners,
            'presetImages' => [
                ['label' => 'Bahar Modası Kampanyası', 'path' => 'images/banners/spring-fashion.svg'],
                ['label' => 'Teknoloji Haftası Kampanyası', 'path' => 'images/banners/tech-week.svg'],
                ['label' => 'Ev & Yaşam Kampanyası', 'path' => 'images/banners/home-living.svg'],
            ],
        ]);
    }

    public function store(StoreBannerRequest $request): RedirectResponse
    {
        Banner::query()->create($request->validated());

        return back()->with('status', 'admin-banner-created');
    }

    public function update(StoreBannerRequest $request, Banner $banner): RedirectResponse
    {
        $banner->update($request->validated());

        return back()->with('status', 'admin-banner-updated');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();

        return back()->with('status', 'admin-banner-deleted');
    }
}
