<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\TravelRequest;
use App\Support\PrivateFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Base controller untuk Tickets, Hotel, Visa (struktur CRUD sama, field berbeda).
 */
abstract class TravelItemController extends Controller implements HasMiddleware
{
    /** @var class-string<Model> */
    protected string $model;

    protected string $request;

    protected string $module;

    protected string $view;       // folder view, mis. 'travel.tickets'

    protected string $route;      // mis. 'travel.tickets'

    protected string $label;

    protected bool $hasFile = false;

    protected array $with = [];

    public static function middleware(): array
    {
        $m = (new static)->module;

        return [
            new Middleware("permission:$m.view", only: ['index']),
            new Middleware("permission:$m.create", only: ['create', 'store']),
            new Middleware("permission:$m.edit", only: ['edit', 'update']),
            new Middleware("permission:$m.delete", only: ['destroy']),
        ];
    }

    abstract protected function filterQuery($query, Request $request): void;

    abstract protected function extraOptions(): array;

    public function index(Request $request): View
    {
        $query = $this->model::query()->with($this->with);
        $this->filterQuery($query, $request);

        return view("{$this->view}.index", ['items' => $query->paginate(20)->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $item = new $this->model($this->defaults($request));

        return view("{$this->view}.form", $this->options() + ['item' => $item]);
    }

    public function store(): RedirectResponse
    {
        $request = app($this->request);
        $data = $this->withFile($request, collect($request->validated())->except('file')->all());
        $item = $this->model::create($data);
        $this->afterSave($item);

        return $this->redirectAfter($item, __(':value1 berhasil ditambahkan.', ['value1' => __($this->label)]));
    }

    public function edit(string $id): View
    {
        return view("{$this->view}.form", $this->options() + ['item' => $this->model::findOrFail($id)]);
    }

    public function update(string $id): RedirectResponse
    {
        $item = $this->model::findOrFail($id);
        $previousFile = $this->hasFile ? $item->file_path : null;
        $request = app($this->request);
        $data = $this->withFile($request, collect($request->validated())->except('file')->all(), $item);
        $item->update($data);
        $this->afterSave($item);
        if (isset($data['file_path']) && $previousFile !== $data['file_path']) {
            PrivateFiles::deleteAfterCommit($previousFile);
        }

        return $this->redirectAfter($item, __(':value1 berhasil diperbarui.', ['value1' => __($this->label)]));
    }

    public function destroy(string $id): RedirectResponse
    {
        $item = $this->model::findOrFail($id);
        $item->delete();
        if ($this->hasFile && $item->file_path) {
            Storage::disk('private')->delete($item->file_path);
        }

        return back()->with('success', __(':value1 dihapus.', ['value1' => __($this->label)]));
    }

    protected function defaults(Request $request): array
    {
        $tr = $request->travel_request_id ? TravelRequest::find($request->travel_request_id) : null;

        return [
            'travel_request_id' => $tr?->id,
            'crew_id' => $tr?->crew_id,
            'currency_id' => Currency::where('code', 'IDR')->value('id'),
        ];
    }

    protected function afterSave($item): void
    {
        $item->travelRequest?->markBookedIfSubmitted();
    }

    protected function withFile($request, array $data, $item = null): array
    {
        if ($this->hasFile && $request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store("travel/{$this->module}", 'private');
        }

        return $data;
    }

    protected function redirectAfter($item, string $message): RedirectResponse
    {
        return $item->travel_request_id && request('back') === 'request'
            ? redirect()->route('travel.requests.show', $item->travel_request_id)->with('success', $message)
            : redirect()->route("{$this->route}.index")->with('success', $message);
    }

    protected function options(): array
    {
        return $this->extraOptions() + [
            'label' => $this->label,
            'route' => $this->route,
            'currencies' => Currency::active()->orderBy('code')->pluck('code', 'id'),
            'travelRequests' => TravelRequest::with('crew')->whereNot('status', 'cancelled')->latest()->limit(300)->get()->mapWithKeys(fn ($t) => [$t->id => $t->label]),
        ];
    }
}
