<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Site\ContentRepository as Repo;
use App\Site\ContentTypes;
use App\Site\SiteUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Contenus du site vitrine (réalisations, services, certifications, blog, pages…) : un seul contrôleur piloté par ContentTypes. */
class ContentController extends Controller
{
    public function index(Request $request, string $type): View
    {
        $def = ContentTypes::get($type);
        $status = in_array($request->query('status'), ['draft', 'published'], true) ? $request->query('status') : null;
        return view('site.index', ['def' => $def, 'rows' => Repo::list($def, $status), 'status' => $status]);
    }

    public function create(string $type): View
    {
        $def = ContentTypes::get($type);
        abort_if($def['fixed'], 404);
        $defaults = ['status' => 'draft', 'is_active' => 1, 'sort_order' => 0, 'icon' => 'code'];
        return $this->form($def, null, (object) array_intersect_key($defaults, $def['fields']));
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $def = ContentTypes::get($type);
        abort_if($def['fixed'], 404);
        $id = Repo::save($def, $request, null);
        return redirect()->route('site.edit', [$type, $id])->with('status', __('site.saved'));
    }

    public function edit(string $type, int $id): View
    {
        $def = ContentTypes::get($type);
        $row = Repo::find($def, $id) ?? abort(404);
        return $this->form($def, $row, $row);
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $def = ContentTypes::get($type);
        $row = Repo::find($def, $id) ?? abort(404);
        Repo::save($def, $request, $row);
        return redirect()->route('site.edit', [$type, $id])->with('status', __('site.saved'));
    }

    public function toggle(string $type, int $id): RedirectResponse
    {
        $def = ContentTypes::get($type);
        abort_if($def['publish'] === null, 404);
        $row = Repo::find($def, $id) ?? abort(404);
        $on = Repo::toggle($def, $row);
        return back()->with('status', __($on ? 'site.published_done' : 'site.unpublished_done'));
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $def = ContentTypes::get($type);
        abort_if($def['fixed'], 404);
        $row = Repo::find($def, $id) ?? abort(404);
        Repo::delete($def, $row);
        return redirect()->route('site.index', $type)->with('status', __('site.deleted'));
    }

    /** Aperçu des images du site servi par le CRM (CSP « self », et fonctionne aussi en local). */
    public function upload(string $folder, string $file): BinaryFileResponse
    {
        $path = SiteUploader::path($folder, $file) ?? abort(404);
        return response()->file($path)->setPublic()->setMaxAge(86400);
    }

    private function form(array $def, ?object $row, object $values): View
    {
        $options = [];
        foreach ($def['fields'] as $name => $spec) {
            if ($spec[0] === 'select') {
                $options[$name] = Repo::options($spec[1]);
            }
        }
        return view('site.form', ['def' => $def, 'row' => $row, 'values' => $values, 'options' => $options]);
    }
}
