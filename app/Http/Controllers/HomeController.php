<?php

namespace App\Http\Controllers;

use App\Enums\Category;
use App\Enums\District;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $latest = Item::query()->listed()->withoutBlocked($request->user())->with('photos')->latest()->limit(4)->get();

        return Inertia::render('Home', [
            'latest' => ItemResource::collection($latest)->resolve(),
            'categories' => Category::options(),
            'districts' => District::options(),
        ]);
    }
}
