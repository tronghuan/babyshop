<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller
{
    public function index()
    {
        $addresses = Auth::user()->addresses()->orderByDesc('is_default')->get();

        return view('shop.account.addresses', compact('addresses'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $this->persistDefault($data);

        Auth::user()->addresses()->create($data);

        return back()->with('success', 'Đã thêm địa chỉ.');
    }

    public function update(Request $request, Address $address)
    {
        abort_unless($address->user_id === Auth::id(), 403);

        $data = $this->validateData($request);
        $this->persistDefault($data);

        $address->update($data);

        return back()->with('success', 'Đã cập nhật địa chỉ.');
    }

    public function destroy(Address $address)
    {
        abort_unless($address->user_id === Auth::id(), 403);
        $address->delete();

        return back()->with('success', 'Đã xóa địa chỉ.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'receiver_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'province' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'ward' => ['required', 'string', 'max:255'],
            'address_line' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }

    /** Nếu đặt làm mặc định thì bỏ mặc định các địa chỉ khác. */
    private function persistDefault(array &$data): void
    {
        $data['is_default'] = (bool) ($data['is_default'] ?? false);
        if ($data['is_default']) {
            Auth::user()->addresses()->update(['is_default' => false]);
        }
    }
}
