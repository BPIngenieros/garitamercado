<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminCatalog;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCatalogRequest;
use App\Support\Pen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(AdminCatalog $catalog): View
    {
        $items = $catalog->model()->newQuery()
            ->when($catalog !== AdminCatalog::Customers, fn ($query) => $query->orderBy('sort_order'))
            ->orderBy('name')->orderBy('id')->paginate(25);

        return view('admin.catalog', compact('catalog', 'items'));
    }

    public function edit(AdminCatalog $catalog, ?int $record = null): View
    {
        $item = $record === null ? $catalog->model() : $catalog->model()->newQuery()->findOrFail($record);

        return view('admin.catalog-edit', compact('catalog', 'item'));
    }

    public function save(SaveCatalogRequest $request, AdminCatalog $catalog, ?int $record = null): RedirectResponse
    {
        $item = $record === null ? $catalog->model() : $catalog->model()->newQuery()->findOrFail($record);
        $data = $request->validated();
        if ($catalog === AdminCatalog::Tariffs) {
            $data['price_cents'] = Pen::cents($data['price']);
            unset($data['price']);
        }

        $this->persist($item, $data, $catalog);

        return to_route('admin.catalog', $catalog)->with('status', 'Cambios guardados.');
    }

    private function persist(Model $item, array $data, AdminCatalog $catalog): void
    {
        try {
            $item->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(match ($catalog) {
                AdminCatalog::Tariffs => ['shortcut' => 'Ese atajo ya pertenece a otra tarifa activa.'],
                AdminCatalog::Fruits => ['name' => 'Este nombre ya está registrado.'],
                AdminCatalog::Customers => ['document' => 'Este documento ya pertenece a un cliente.'],
            });
        }
    }
}
