<?php

declare(strict_types=1);

namespace Trusteed\AgentQuote;

/**
 * Presupuesto con el motor de carrito de PrestaShop: carrito y dirección
 * transitorios, se calcula y se borran. Única clase de AgentQuote que toca PS.
 */
final class PsCartQuoter implements QuotePort
{
    public function __construct(private \Context $context)
    {
    }

    public function quote(array $input): array
    {
        $context = $this->context;
        $previous = [$context->cart, $context->currency, $context->country];
        $address = null;
        $cart = null;
        try {
            $idShop = (int) $context->shop->id;
            $idLang = (int) \Configuration::get('PS_LANG_DEFAULT');
            foreach ($input['lines'] as $line) {
                $this->assertSellable($line, $idLang, $idShop);
            }
            $currency = $this->currency($input['currency'], $idLang, $idShop);
            [$address, $country] = $this->address($input['shipping_address']);
            if (!$address->add()) {
                throw new \RuntimeException('address not saved');
            }
            $context->currency = $currency;
            $context->country = $country;

            $cart = new \Cart();
            $cart->id_shop = $idShop;
            $cart->id_lang = $idLang;
            $cart->id_currency = (int) $currency->id;
            $cart->id_customer = 0;
            $cart->id_address_delivery = (int) $address->id;
            $cart->id_address_invoice = (int) $address->id;
            if (!$cart->add()) {
                throw new \RuntimeException('cart not saved');
            }
            $context->cart = $cart;

            $this->addLines($cart, $input['lines']);
            // updateQty deja las líneas de un invitado con dirección 0: los impuestos necesitan la real.
            $cart->updateAddressId(0, (int) $address->id);
            $this->refresh($cart);
            // Antes que los cupones: uno limitado a un transportista se valida contra el elegido.
            $shipping = $this->selectShipping($cart, (int) $address->id, $input['shipping_method_id']);
            $this->addCoupons($cart, $input['coupons']);
            $this->refresh($cart);

            return $this->read($cart, $currency, $shipping);
        } finally {
            $this->discard($cart);
            $this->discard($address);
            [$context->cart, $context->currency, $context->country] = $previous;
        }
    }

    /** @param array{product_id:int,variation_id:int,qty:int} $line */
    private function assertSellable(array $line, int $idLang, int $idShop): void
    {
        $id = $line['product_id'];
        $product = new \Product($id, false, $idLang, $idShop);
        $sellable = \Validate::isLoadedObject($product)
            && $product->active
            && $product->available_for_order
            && $product->visibility !== 'none'
            && $product->isAssociatedToShop($idShop)
            && \Product::checkAccessStatic($id, 0);
        if ($sellable && $line['variation_id'] > 0) {
            $combination = new \Combination($line['variation_id']);
            $sellable = \Validate::isLoadedObject($combination) && (int) $combination->id_product === $id;
        } elseif ($sellable) {
            // Sin combinación en un producto que las tiene, PS cobraría el precio base de nada comprable.
            $sellable = !$product->hasAttributes();
        }
        if (!$sellable) {
            throw new QuoteError(409, 'line_unavailable', 'Item unavailable.');
        }
    }

    private function currency(string $iso, int $idLang, int $idShop): \Currency
    {
        $id = $iso === '' ? 0 : (int) \Currency::getIdByIsoCode($iso, $idShop);
        if ($id > 0) {
            $currency = new \Currency($id, $idLang, $idShop);
            if (\Validate::isLoadedObject($currency) && $currency->active) {
                return $currency;
            }
        }

        // La respuesta declara su moneda y la API rechaza la que no coincide: aquí no se convierte.
        return new \Currency((int) \Configuration::get('PS_CURRENCY_DEFAULT'), $idLang, $idShop);
    }

    /**
     * @param array<string,string> $in
     * @return array{0:\Address,1:\Country}
     */
    private function address(array $in): array
    {
        $invalid = new QuoteError(422, 'invalid_address', 'Invalid shipping address.');
        $iso = $in['country'] ?? '';
        // getByIso hace die() con un código mal formado.
        if (preg_match('/^[A-Z]{2}\z/', $iso) !== 1) {
            throw $invalid;
        }
        $idCountry = (int) \Country::getByIso($iso, true);
        if ($idCountry <= 0) {
            throw $invalid;
        }
        $country = new \Country($idCountry);
        $idState = 0;
        if ($country->contains_states) {
            $state = $in['state'] ?? '';
            foreach (self::stateCodes($state, $iso) as $code) {
                if ($idState = (int) \State::getIdByIso($code, $idCountry)) {
                    break;
                }
            }
            if ($idState <= 0) {
                throw $invalid;
            }
        }
        $zip = $in['postcode'] ?? '';
        if (($country->need_zip_code || $zip !== '') && !$country->checkZipCode($zip)) {
            throw $invalid;
        }

        $address = new \Address();
        $address->alias = 'trusteed-quote';
        $address->id_customer = 0;
        $address->id_country = $idCountry;
        $address->id_state = $idState;
        $address->firstname = ($in['first_name'] ?? '') ?: 'Agent';
        $address->lastname = ($in['last_name'] ?? '') ?: 'Quote';
        $address->address1 = ($in['address_1'] ?? '') ?: '-';
        $address->address2 = $in['address_2'] ?? '';
        $address->city = ($in['city'] ?? '') ?: '-';
        $address->company = $in['company'] ?? '';
        $address->phone = $in['phone'] ?? '';
        $address->postcode = $zip;
        // España y otros países exigen DNI al validar: marcador, la dirección se borra al acabar.
        $address->dni = $country->need_identification_number ? '00000000' : '';
        if ($address->validateFields(false) !== true) {
            throw $invalid;
        }

        return [$address, $country];
    }

    /**
     * PrestaShop guarda las provincias españolas como `ES-PO`; el agente (y Woo) mandan `PO`.
     *
     * @return list<string>
     */
    public static function stateCodes(string $state, string $countryIso): array
    {
        return $state === '' ? [] : [$state, $countryIso . '-' . $state];
    }

    /** @param list<array{product_id:int,variation_id:int,qty:int}> $lines */
    private function addLines(\Cart $cart, array $lines): void
    {
        // `line_unavailable` y no otro código: la API solo así deja de decir «reintenta».
        $outOfStock = new QuoteError(409, 'line_unavailable', 'Not enough stock.');
        foreach ($lines as $line) {
            // false = sin stock; -1 = por debajo de la cantidad mínima.
            if ($cart->updateQty($line['qty'], $line['product_id'], $line['variation_id']) !== true) {
                throw $outOfStock;
            }
        }
        if ($cart->checkQuantities(true) !== true) {
            throw $outOfStock;
        }
    }

    /** @param list<string> $codes */
    private function addCoupons(\Cart $cart, array $codes): void
    {
        $invalid = new QuoteError(422, 'coupon_invalid', 'Coupon not valid.');
        foreach ($codes as $code) {
            $id = (int) \CartRule::getIdByCode($code);
            if ($id <= 0) {
                throw $invalid;
            }
            $rule = new \CartRule($id, (int) $cart->id_lang);
            // display_error = false: con true, checkValidity devuelve null cuando el cupón ES válido.
            if ($rule->checkValidity($this->context, false, false) !== true || !$cart->addCartRule($id)) {
                throw $invalid;
            }
        }
    }

    /**
     * Sólo opciones de un único transportista ("3,"): son las que tienen un id.
     *
     * @return array{chosen:?array<string,mixed>,rates:list<array<string,mixed>>}
     */
    private function selectShipping(\Cart $cart, int $idAddress, ?string $wanted): array
    {
        if ($cart->isVirtualCart()) {
            return ['chosen' => null, 'rates' => []];
        }
        $rates = [];
        foreach ($cart->getDeliveryOptionList(null, true)[$idAddress] ?? [] as $key => $option) {
            if (preg_match('/^(\d+),\z/', (string) $key, $m) !== 1) {
                continue;
            }
            $name = (string) $option['carrier_list'][(int) $m[1]]['instance']->name;
            $rates[$m[1]] = [
                'id' => $m[1],
                // PS guarda '0' para «el nombre de la tienda».
                'label' => $name === '0' ? (string) \Configuration::get('PS_SHOP_NAME') : $name,
                'cost_cents' => self::cents($option['total_price_without_tax']),
            ];
        }
        if ($rates === []) {
            throw new QuoteError(422, 'no_shipping_rates', 'No shipping method is available for this address.');
        }
        if ($wanted !== null && !isset($rates[$wanted])) {
            throw new QuoteError(409, 'shipping_method_unavailable', 'The chosen shipping method is not available.');
        }
        $default = rtrim((string) ($cart->getDeliveryOption(null, false, false)[$idAddress] ?? ''), ',');
        $chosen = $rates[$wanted ?? $default] ?? reset($rates);
        $cart->setDeliveryOption([$idAddress => $chosen['id'] . ',']);

        return ['chosen' => $chosen, 'rates' => array_values($rates)];
    }

    /**
     * @param array<string,mixed> $shipping
     * @return array<string,mixed>
     */
    private function read(\Cart $cart, \Currency $currency, array $shipping): array
    {
        $lines = [];
        foreach ($cart->getProducts(true) as $row) {
            $lines[] = [
                'product_id' => (int) $row['id_product'],
                'variation_id' => (int) $row['id_product_attribute'],
                'qty' => (int) $row['cart_quantity'],
                'line_total_cents' => self::cents($row['total']),
            ];
        }

        return [
            'currency' => strtoupper((string) $currency->iso_code),
            'subtotal_cents' => self::cents($cart->getOrderTotal(false, \Cart::ONLY_PRODUCTS)),
            'discount_cents' => self::cents($cart->getOrderTotal(false, \Cart::ONLY_DISCOUNTS)),
            'shipping_cents' => self::cents($cart->getOrderTotal(false, \Cart::ONLY_SHIPPING)),
            'total_cents' => self::cents($cart->getOrderTotal(true, \Cart::BOTH)),
            'lines' => $lines,
            'shipping' => $shipping,
        ];
    }

    /** PS cachea por id de carrito (virtual, paquetes, productos): hay que releer tras cada cambio. */
    private function refresh(\Cart $cart): void
    {
        \Cart::resetStaticCache();
        $cart->getProducts(true);
    }

    private function discard(?\ObjectModel $object): void
    {
        if ($object === null || !$object->id) {
            return;
        }
        try {
            if (!$object->delete()) {
                \PrestaShopLogger::addLog('[trusteed] quote cleanup failed: ' . get_class($object), 3);
            }
        } catch (\Throwable $e) {
            // No se relanza: taparía el error original del presupuesto.
            \PrestaShopLogger::addLog('[trusteed] quote cleanup failed: ' . get_class($e), 3);
        }
    }

    private static function cents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
