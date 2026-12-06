<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveResultsRequest;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

// Внесення результатів завершеного заїзду (місця і найкращі кола)
class ResultController extends Controller
{
    private const NOT_READY = 'Результати можна вносити лише після завершення опублікованого або архівного заїзду.';

    public function edit(Item $item)
    {
        if (! $item->acceptsResults()) {
            return redirect()->route('admin.items.show', $item)->with('error', self::NOT_READY);
        }

        // Рядок форми на кожного допущеного учасника. Лічильники потрібні для картки при наведенні на ім'я.
        $participants = $item->admittedApplications()
            ->with(['user' => fn ($query) => $query->withRacingStats()])
            ->get()
            ->sortBy('user.name')
            ->values();

        // Уже внесені результати, щоб показати їх у полях
        $results = $item->results()->get()->keyBy('user_id');

        return view('admin.items.results', compact('item', 'participants', 'results'));
    }

    public function update(SaveResultsRequest $request, Item $item)
    {
        if (! $item->acceptsResults()) {
            return redirect()->route('admin.items.show', $item)->with('error', self::NOT_READY);
        }

        // Старі результати заїзду видаляємо і записуємо нові в одній транзакції.
        // Оновлювати рядки по одному не можна: unique(item_id, position) не дасть двом гонщикам помінятися місцями.
        DB::transaction(function () use ($request, $item) {
            $item->results()->delete();

            foreach ($request->results() as $userId => $row) {
                $item->results()->create(['user_id' => $userId] + $row);
            }
        });

        return redirect()->route('admin.items.results.edit', $item)->with('success', 'Результати заїзду збережено.');
    }
}
