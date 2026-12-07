<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentRequest extends FormRequest
{
    /**
     * Otorisasi: Hanya Admin dan Operator yang boleh memperbarui data shipment (Slide 05 & 13)
     */
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * Aturan Validasi Pembaruan Shipment (Slide 12 & 16)
     */
    public function rules(): array
    {
        return [
            'customer_id'        => ['sometimes', 'exists:users,id'],
            'carrier_id'         => ['sometimes', 'exists:carriers,id'],
            'origin_id'          => ['sometimes', 'exists:locations,id', 'different:destination_id'],
            'destination_id'     => ['sometimes', 'exists:locations,id', 'different:origin_id'],
            'expected_departure' => ['sometimes', 'date'],
            'expected_arrival'   => ['sometimes', 'date'],
            'estimated_arrival'  => ['sometimes', 'nullable', 'date'],
            'notes'              => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
