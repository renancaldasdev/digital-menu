<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\FulfillmentType;
use App\Enums\PaymentMethod;
use App\Support\CurrentStore;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Shape of the checkout. Prices, option limits and store rules are checked by CheckoutService. */
class StoreOrderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $phone = $this->input('customer_phone');

        if (is_string($phone)) {
            $digits = (string) preg_replace('/\D+/', '', $phone);
            // "+55 11 91234-5678" and "11 91234-5678" are the same customer.
            $this->merge(['customer_phone' => strlen($digits) > 11 && str_starts_with($digits, '55') ? substr($digits, 2) : $digits]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $delivery = FulfillmentType::Delivery->value;

        return [
            'order_id' => ['required', 'ulid'],
            'expected_total_cents' => ['required', 'integer'],
            'items' => ['required', 'array', 'list', 'max:50'],
            'items.*.product_id' => ['required', 'string'],
            'items.*.option_ids' => ['present', 'array', 'max:100'],
            'items.*.option_ids.*' => ['string'],
            'items.*.quantity' => ['required', 'integer', 'between:1,99'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'fulfillment_type' => ['required', Rule::enum(FulfillmentType::class)],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'digits_between:10,11'],
            'delivery_zone_id' => [
                'exclude_unless:fulfillment_type,'.$delivery, 'required', 'string',
                Rule::exists('delivery_zones', 'public_id')
                    ->where('store_id', app(CurrentStore::class)->id())
                    ->where('is_active', true),
            ],
            'address' => ['exclude_unless:fulfillment_type,'.$delivery, 'required', 'string', 'max:255'],
            'address_complement' => ['exclude_unless:fulfillment_type,'.$delivery, 'nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'change_for_cents' => [
                'exclude_unless:payment_method,'.PaymentMethod::Cash->value, 'nullable', 'integer', 'between:1,100000000',
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.*' => 'Confira os itens do seu carrinho.',
            'items.*.*' => 'Confira os itens do seu carrinho.',
            'customer_phone.digits_between' => 'Informe o WhatsApp com DDD, por exemplo (11) 91234-5678.',
            'delivery_zone_id.required' => 'Escolha o bairro da entrega.',
            'delivery_zone_id.exists' => 'A loja não entrega mais neste bairro. Escolha outro.',
            'fulfillment_type.required' => 'Escolha como receber o pedido.',
            'payment_method.required' => 'Escolha a forma de pagamento.',
            'change_for_cents.*' => 'Informe um valor válido para o troco.',
            '*.max' => 'Use um texto mais curto.',
        ];
    }
}
