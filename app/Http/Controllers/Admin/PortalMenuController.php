<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalMenuItem;
use App\Support\PortalSection;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PortalMenuController extends Controller
{
    public function index(): View
    {
        $items = PortalMenuItem::query()->whereNull('parent_id')->with('children')->orderBy('position')->orderBy('id')->get();

        return view('portal-admin.menu', compact('items'));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new PortalMenuItem);
    }

    public function update(Request $request, PortalMenuItem $item): RedirectResponse
    {
        return $this->save($request, $item);
    }

    private function save(Request $request, PortalMenuItem $item): RedirectResponse
    {
        $paths = ['/', '/courses', '/branches', ...array_map(fn (string $slug): string => '/'.$slug, PortalSection::publicPaths())];
        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('portal_menu_items')->ignore($item),
            ],
            'label_bn' => ['required', 'string', 'max:160'],
            'label_en' => ['required', 'string', 'max:160'],
            'parent_id' => [
                'nullable', 'integer', Rule::exists('portal_menu_items', 'id')->whereNull('parent_id'),
                function (string $attribute, mixed $value, Closure $fail) use ($item): void {
                    if ($item->exists && ((int) $value === $item->id || $item->children()->exists())) {
                        $fail(__('portal.menu_parent_error'));
                    }
                },
            ],
            'destination' => [
                'bail', 'nullable', 'required_with:parent_id', 'string', 'max:2048',
                function (string $attribute, string $value, Closure $fail) use ($paths): void {
                    if (in_array($value, $paths, true)) {
                        return;
                    }

                    if (! filter_var($value, FILTER_VALIDATE_URL) || ! in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true)) {
                        $fail(__('portal.menu_destination_error'));
                    }
                },
            ],
            'position' => ['required', 'integer', 'between:0,9999'],
            'is_visible' => ['required', 'boolean'],
        ]);

        $item->fill($data)->save();

        return to_route('portal-admin.menu.index')->with('success', __('portal.saved'));
    }
}
