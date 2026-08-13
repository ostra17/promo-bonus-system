<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Promocode;
use App\Models\PromoClaim;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PromoController extends Controller
{
    // ТІКЕТ 1: POST /api/promo/claim (Активація промокоду)
    public function claim(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|min:6|max:12|regex:/^[a-zA-Z0-9]+$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Некоректний формат промокоду. Формат: 6-12 латинських літер та цифр.',
                'errors' => $validator->errors()
            ], 422);
        }

        $code = $request->input('code');

        try {
            return DB::transaction(function () use ($request, $code) {
                // Отримуємо юзера (за замовчуванням ID 1 для тесту)
                $userId = $request->user() ? $request->user()->id : 1;
                
                // Блокуємо рядок юзера в БД для захисту від Race Condition
                $user = User::where('id', $userId)->lockForUpdate()->first();

                if (!$user) {
                    return response()->json(['message' => 'Користувача не знайдено.'], 404);
                }

                $promocode = Promocode::where('code', $code)->first();

                if (!$promocode || !$promocode->is_active) {
                    return response()->json(['message' => 'Промокод не існує або неактивний.'], 400);
                }

                if ($promocode->expires_at && $promocode->expires_at->isPast()) {
                    return response()->json(['message' => 'Термін дії промокоду вичерпано.'], 400);
                }

                // Перевірка на повторне використання
                $existingClaim = PromoClaim::where('user_id', $user->id)
                    ->where('promocode_id', $promocode->id)
                    ->where('status', 'claimed')
                    ->first();

                if ($existingClaim) {
                    return response()->json(['message' => 'Ви вже використали цей промокод.'], 400);
                }

                // Нарахування бонусу на баланс
                $user->balance += $promocode->bonus_amount;
                $user->save();

                // Запис історії
                $claim = PromoClaim::create([
                    'user_id' => $user->id,
                    'promocode_id' => $promocode->id,
                    'bonus_amount' => $promocode->bonus_amount,
                    'status' => 'claimed',
                ]);

                return response()->json([
                    'message' => 'Бонус успішно нараховано!',
                    'bonus_amount' => (float)$promocode->bonus_amount,
                    'new_balance' => (float)$user->balance,
                    'claim' => $claim
                ], 200);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => 'Помилка сервера при обробці бонусу.'], 500);
        }
    }

    // ТІКЕТ 1: GET /api/promo/history (Історія з пагінацією)
    public function history(Request $request)
    {
        $userId = $request->user() ? $request->user()->id : 1;
        $status = $request->query('status');

        $user = User::find($userId);

        $query = PromoClaim::with('promocode')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc');

        if (in_array($status, ['claimed', 'revoked'])) {
            $query->where('status', $status);
        }

        $history = $query->paginate(10);

        return response()->json([
            'current_balance' => (float)($user ? $user->balance : 0),
            'history' => $history
        ]);
    }

    // ТІКЕТ 2: PATCH /api/promo/{claimId}/revoke (Скасування бонусу)
    public function revoke(Request $request, $claimId)
    {
        try {
            return DB::transaction(function () use ($request, $claimId) {
                $userId = $request->user() ? $request->user()->id : 1;
                $user = User::where('id', $userId)->lockForUpdate()->first();

                if (!$user) {
                    return response()->json(['message' => 'Користувача не знайдено.'], 404);
                }

                $claim = PromoClaim::where('id', $claimId)
                    ->where('user_id', $user->id)
                    ->first();

                if (!$claim) {
                    return response()->json(['message' => 'Запис про бонус не знайдено.'], 404);
                }

                if ($claim->status === 'revoked') {
                    return response()->json(['message' => 'Цей бонус вже скасовано. Повторне скасування неможливе.'], 400);
                }

                // Списання суми бонусу
                $user->balance -= $claim->bonus_amount;
                $user->save();

                $claim->status = 'revoked';
                $claim->save();

                return response()->json([
                    'message' => 'Бонус успішно скасовано.',
                    'deducted_amount' => (float)$claim->bonus_amount,
                    'new_balance' => (float)$user->balance,
                    'claim' => $claim
                ], 200);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => 'Помилка при скасуванні бонусу.'], 500);
        }
    }
}