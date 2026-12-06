<?php

namespace App\Services\Order;

use App\Models\Promotion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    public function listing(bool $admin = false)
    {
        $q = Promotion::query();
        if (! $admin) {
            $q->where('active', true)->where('starts_at', '<=', now())->where('ends_at', '>', now());
        }

        return $q->orderByDesc('id')->paginate(50);
    }

    public function save(array $data, ?int $id = null): Promotion
    {
        return DB::transaction(function () use ($data, $id) {
            if (($data['type'] === 'percent' && $data['value'] > 100) || Promotion::where('code', $data['code'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists()) {
                throw ValidationException::withMessages(['code' => [__('messages.order_voucher')]]);
            }
            $model = $id ? Promotion::whereKey($id)->lockForUpdate()->firstOrFail() : new Promotion;
            $model->fill($data)->save();

            return $model;
        });
    }
}
