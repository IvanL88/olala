<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $today = now()->timezone(config('app.timezone'))->toDateString();
        $sort = $request->string('sort')->toString() ?: 'created_at';
        $direction = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
        if (! in_array($sort, ['code', 'percent', 'used_count', 'ends_on', 'created_at'], true)) {
            $sort = 'created_at';
        }

        $coupons = Coupon::query()
            ->when($request->filled('q'), fn ($query) => $query->where('code', 'like', '%'.strtoupper($request->string('q')->trim()).'%'))
            ->when($request->input('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($request->input('vigencia') === 'vigente', function ($query) use ($today) {
                $query->where('is_active', true)
                    ->whereColumn('used_count', '<', 'max_uses')
                    ->where(fn ($inner) => $inner->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
                    ->where(fn ($inner) => $inner->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
            })
            ->when($request->input('vigencia') === 'programado', fn ($query) => $query->whereDate('starts_on', '>', $today))
            ->when($request->input('vigencia') === 'vencido', fn ($query) => $query->whereDate('ends_on', '<', $today))
            ->when($request->input('vigencia') === 'agotado', fn ($query) => $query->whereColumn('used_count', '>=', 'max_uses'))
            ->orderBy($sort, $direction)
            ->paginate(20)
            ->withQueryString();

        return view('admin.coupons.index', compact('coupons', 'sort', 'direction'));
    }

    public function create()
    {
        return view('admin.coupons.form', ['coupon' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validateCoupon($request);
        Coupon::query()->create($data + ['used_count' => 0]);

        return redirect()->route('admin.coupons.index')->with('success', 'Cupón creado.');
    }

    public function show(Coupon $coupon)
    {
        $coupon->load(['redemptions' => fn ($query) => $query->latest()->with('order')]);

        return view('admin.coupons.show', compact('coupon'));
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.form', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validateCoupon($request, $coupon));

        return redirect()->route('admin.coupons.edit', $coupon)->with('success', 'Cupón actualizado.');
    }

    public function toggle(Coupon $coupon)
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', $coupon->is_active ? 'Cupón activado.' : 'Cupón desactivado.');
    }

    /** @return array<string, mixed> */
    private function validateCoupon(Request $request, ?Coupon $coupon = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => 'nullable|string|max:125',
            'percent' => 'required|numeric|min:0.01|max:100',
            'max_uses' => 'required|integer|min:1',
            'starts_on' => 'nullable|date',
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'is_active' => 'nullable|boolean',
        ], [
            'code.required' => 'El código es obligatorio.',
            'code.unique' => 'Ese código ya existe.',
            'code.regex' => 'El código solo puede tener letras, números, guiones y guion bajo.',
            'percent.required' => 'El porcentaje es obligatorio.',
            'percent.min' => 'El porcentaje tiene que ser mayor que 0.',
            'percent.max' => 'El porcentaje no puede pasar de 100.',
            'max_uses.required' => 'Indicá la cantidad máxima de usos.',
            'max_uses.min' => 'El cupón tiene que permitir al menos un uso.',
            'ends_on.after_or_equal' => 'El vencimiento no puede ser anterior al inicio.',
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active');
        if ($coupon && (int) $data['max_uses'] < $coupon->used_count) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'max_uses' => 'El máximo no puede ser menor que los usos ya realizados.',
            ]);
        }

        $exists = Coupon::query()->where('code', $data['code'])->when($coupon, fn ($query) => $query->where('id', '!=', $coupon->id))->exists();
        if ($exists) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'code' => 'Ese código ya existe.',
            ]);
        }

        return $data;
    }
}
