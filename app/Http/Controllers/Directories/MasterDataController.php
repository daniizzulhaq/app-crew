<?php

namespace App\Http\Controllers\Directories;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Base controller CRUD master data (Directories).
 * Subclass cukup mendefinisikan model, module, form request, fields() dan columns().
 */
abstract class MasterDataController extends Controller implements HasMiddleware
{
    /** @var class-string<Model> */
    protected string $model;

    /** @var class-string<\Illuminate\Foundation\Http\FormRequest> */
    protected string $request;

    protected string $module;        // kunci permission, mis. 'ranks'
    protected string $route;         // prefix nama route, mis. 'directories.ranks'
    protected string $title;         // judul halaman
    protected string $singular;      // nama tunggal, mis. 'Rank'
    protected array $searchable = ['name'];
    protected array $with = [];
    protected string $orderBy = 'name';

    /** Definisi field form: name, label, type (text|number|email|select|checkbox|textarea), options, required, col, help */
    abstract protected function fields(): array;

    /** Kolom tabel: [label, value (string attr | closure), class?] */
    abstract protected function columns(): array;

    public static function middleware(): array
    {
        $module = (new static)->module;

        return [
            new Middleware("permission:$module.view", only: ['index']),
            new Middleware("permission:$module.create", only: ['create', 'store']),
            new Middleware("permission:$module.edit", only: ['edit', 'update']),
            new Middleware("permission:$module.delete", only: ['destroy']),
        ];
    }

    /** Filter tambahan (dropdown) di halaman index: [name => [label, options]] */
    protected function filters(): array
    {
        return [];
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        foreach (array_keys($this->filters()) as $name) {
            if ($request->filled($name)) {
                $query->where($name, $request->input($name));
            }
        }
    }

    protected function query(): Builder
    {
        return $this->model::query()->with($this->with);
    }

    public function index(Request $request): View
    {
        $query = $this->query();

        if ($term = $request->input('q')) {
            $query->where(function ($w) use ($term) {
                foreach ($this->searchable as $col) {
                    $w->orWhere($col, 'like', "%$term%");
                }
            });
        }
        $this->applyFilters($query, $request);

        $items = $query->orderBy($this->orderBy)->paginate(20)->withQueryString();

        return view('directories.master.index', $this->viewData() + [
            'items'   => $items,
            'columns' => $this->columns(),
            'filters' => $this->filters(),
        ]);
    }

    public function create(): View
    {
        return view('directories.master.form', $this->viewData() + [
            'item'   => new $this->model($this->defaults()),
            'fields' => $this->fields(),
        ]);
    }

    public function store(): RedirectResponse
    {
        $data = app($this->request)->validated();
        $this->model::create($this->prepare($data));

        return redirect()->route("{$this->route}.index")->with('success', __(':value1 berhasil ditambahkan.', ['value1' => __($this->singular)]));
    }

    public function edit(string $id): View
    {
        return view('directories.master.form', $this->viewData() + [
            'item'   => $this->model::findOrFail($id),
            'fields' => $this->fields(),
        ]);
    }

    public function update(string $id): RedirectResponse
    {
        $item = $this->model::findOrFail($id);
        $data = app($this->request)->validated();
        $item->update($this->prepare($data));

        return redirect()->route("{$this->route}.index")->with('success', __(':value1 berhasil diperbarui.', ['value1' => __($this->singular)]));
    }

    public function destroy(string $id): RedirectResponse
    {
        $item = $this->model::findOrFail($id);

        try {
            $item->delete();
        } catch (QueryException $e) {
            return back()->with('error', __(':value1 tidak dapat dihapus karena masih digunakan oleh data lain.', ['value1' => __($this->singular)]));
        }

        return redirect()->route("{$this->route}.index")->with('success', __(':value1 berhasil dihapus.', ['value1' => __($this->singular)]));
    }

    /** Nilai default saat membuat data baru. */
    protected function defaults(): array
    {
        return ['is_active' => true];
    }

    /** Normalisasi data sebelum disimpan (checkbox -> boolean). */
    protected function prepare(array $data): array
    {
        foreach ($this->fields() as $f) {
            if (($f['type'] ?? 'text') === 'checkbox') {
                $data[$f['name']] = request()->boolean($f['name']);
            }
        }

        return $data;
    }

    protected function viewData(): array
    {
        return [
            'title'    => __($this->title),
            'singular' => __($this->singular),
            'route'    => $this->route,
            'module'   => $this->module,
        ];
    }
}
