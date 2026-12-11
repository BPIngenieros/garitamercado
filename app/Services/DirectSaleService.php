<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\Customer;
use App\Models\FruitType;
use App\Models\MarketSettings;
use App\Models\Sale;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DirectSaleService
{
    public function register(User $user, array $intent): Sale
    {
        try {
            return DB::transaction(function () use ($user, $intent): Sale {
                $cash = CashRegister::where('user_id', $user->id)
                    ->lockForUpdate()->find($intent['cash_register_id']);

                if (! $cash) {
                    $this->reject('La caja indicada no está disponible para tu usuario.');
                }

                $original = Sale::where('idempotency_key', $intent['idempotency_key'])->first();
                if ($original) {
                    return $this->matchIntent($user, $original, $intent);
                }
                if ($cash->closed_at !== null) {
                    $this->reject('La caja ya no está abierta. Recarga el puesto.');
                }

                $settings = MarketSettings::current();
                $lines = $this->resolveLines($intent, $settings);
                $compound = count($lines) > 1;
                $customer = $intent['customer_id'] === null ? null : Customer::where('is_active', true)->find($intent['customer_id']);
                if ($intent['customer_id'] !== null && ! $customer) {
                    $this->reject('El cliente seleccionado no está disponible. Busca el documento otra vez.');
                }
                $fruitIds = array_merge(
                    array_filter([$intent['fruit_type_id'], $intent['second_fruit_type_id'] ?? null]),
                    $intent['additional_fruit_type_ids'] ?? [],
                );
                $fruitNames = FruitType::where('is_active', true)
                    ->whereIntegerInRaw('id', $fruitIds)->pluck('name', 'id');
                if ($fruitNames->count() !== count($fruitIds)) {
                    $this->reject('Una de las frutas elegidas ya no está disponible en el catálogo. Elige otra o escribe el nombre.');
                }
                $sequence = DB::table('document_sequences')
                    ->where([
                        'document_type' => $intent['document_type'],
                        'series' => $intent['document_type'] === 'ticket' ? $settings->ticket_series : $settings->note_series,
                    ])
                    ->lockForUpdate()->first();
                $number = $sequence->last_number + 1;
                DB::table('document_sequences')->where('id', $sequence->id)->update(['last_number' => $number]);
                $cash->increment('movement_version');

                $sale = Sale::create(array_replace(Arr::except($intent, [
                    'items', 'fruit_type_id', 'second_fruit_type_id', 'additional_fruit_type_ids',
                ]), [
                    'series' => $sequence->series,
                    'number' => $number,
                    'concept' => $compound ? 'Varios servicios' : $lines[0]['concept'],
                    'unit_price_cents' => $compound ? 0 : $lines[0]['unit_price_cents'],
                    'quantity' => array_sum(array_column($lines, 'quantity')),
                    'intent_hash' => $this->hashIntent($intent),
                    'total_cents' => array_sum(array_column($lines, 'total_cents')),
                    'ticket_snapshot' => $settings->ticketData() + [
                        'cashier' => $user->name,
                        'customer' => $customer?->name ?? 'CLIENTE VARIOS',
                        'customer_document' => $customer?->document,
                    ],
                ]));

                if ($compound) {
                    $sale->setRelation('items', $sale->items()->createMany($lines));
                }
                $sale->setRelation('fruits', $sale->fruits()->createMany(array_map(
                    fn (int $id) => ['fruit_type_id' => $id, 'name' => $fruitNames->get($id)],
                    $fruitIds,
                )));

                return $sale;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            // Una misma clave puede disputar la unicidad desde cajas distintas.
            return $this->find($user, $intent) ?? throw $exception;
        }
    }

    public function find(User $user, array $intent): ?Sale
    {
        $sale = Sale::where('idempotency_key', $intent['idempotency_key'])->first();

        return $sale ? $this->matchIntent($user, $sale, $intent) : null;
    }

    private function matchIntent(User $user, Sale $sale, array $intent): Sale
    {
        // Los tickets anteriores a la fase 3 se emitieron siempre con los valores del cobro directo.
        $expected = $sale->intent_hash ?? $this->hashIntent(array_replace(Arr::except($intent, [
            'items', 'second_fruit_type_id', 'additional_fruit_type_ids',
        ]), [
            'cash_register_id' => $sale->cash_register_id,
            'tariff_id' => $sale->tariff_id,
            'unit_price_cents' => $sale->unit_price_cents,
            'quantity' => 1,
            'document_type' => 'ticket',
            'customer_id' => null,
            'fruit_type_id' => null,
            'fruit_name' => null,
            'plate' => null,
            'notes' => null,
        ]));

        if ($sale->cashRegister->user_id !== $user->id || ! hash_equals($expected, $this->hashIntent($intent))) {
            $this->reject('La clave ya fue utilizada para otra operación. El cobro solicitado no se registró.');
        }

        return $sale;
    }

    private function hashIntent(array $intent): string
    {
        ksort($intent);

        return hash('sha256', json_encode($intent, JSON_THROW_ON_ERROR));
    }

    private function resolveLines(array $intent, MarketSettings $settings): array
    {
        $lines = $intent['items'] ?? [Arr::only($intent, ['tariff_id', 'unit_price_cents', 'quantity'])];
        $tariffs = Tariff::whereIn('id', array_filter(array_column($lines, 'tariff_id')))
            ->where('is_active', true)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($lines as $index => &$line) {
            $line['concept'] = $this->resolveConcept($line, $tariffs->get($line['tariff_id']), $settings);
            $line['line_number'] = $index + 1;
            $line['total_cents'] = $line['unit_price_cents'] * $line['quantity'];
        }
        unset($line);

        return $lines;
    }

    private function resolveConcept(array $line, ?Tariff $tariff, MarketSettings $settings): string
    {
        if ($line['tariff_id'] === null) {
            $custom = $settings->customAmount();
            if (! $custom['enabled'] || $line['unit_price_cents'] > $custom['max_cents']) {
                $this->reject('El monto personalizado no está habilitado o supera el límite por ingreso.');
            }

            return 'Otro monto';
        }

        if (! $tariff || $tariff->price_cents <= 0 || $tariff->price_cents > 999999999) {
            $this->reject('La tarifa no está disponible. Recarga el puesto para actualizar las tarifas.');
        }
        if ($tariff->price_cents !== $line['unit_price_cents']) {
            $this->reject('La tarifa cambió. Revisa el nuevo precio antes de cobrar.', [
                'price_change' => ['id' => $tariff->id, 'name' => $tariff->name, 'price' => $tariff->price_cents],
            ]);
        }

        return $tariff->name;
    }

    private function reject(string $message, array $details = []): never
    {
        throw new HttpResponseException(response()->json([
            'rejected' => true,
            'message' => $message,
        ] + $details, 409));
    }
}
