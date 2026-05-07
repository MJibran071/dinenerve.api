<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'profile' => 'array',
            'tax' => 'array',
            'billing' => 'array',
            'notifications' => 'array',
        ];
    }

    /**
     * Default shape aligned with owner dashboard settings UI.
     *
     * @return array<string, mixed>
     */
    public static function defaultPayload(): array
    {
        return [
            'profile' => [
                'name' => 'DineNerve Restaurant',
                'legalName' => '',
                'taxId' => '',
                'email' => '',
                'phone' => '',
                'address' => '',
                'city' => '',
                'state' => '',
                'zipCode' => '',
                'country' => '',
                'website' => '',
            ],
            'tax' => [
                'taxRate' => 10,
                'serviceCharge' => 5,
                'taxInclusive' => false,
                'serviceChargeInclusive' => false,
            ],
            'billing' => [
                'currency' => 'PKR',
                'invoicePrefix' => 'INV-',
                'receiptPrefix' => 'RCP-',
                'autoGenerateInvoice' => true,
                'printReceipt' => true,
                'emailReceipt' => false,
            ],
            'notifications' => [
                'emailNotifications' => true,
                'smsNotifications' => false,
                'orderAlerts' => true,
                'inventoryAlerts' => true,
                'reservationAlerts' => true,
                'paymentAlerts' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function mergedPayload(): array
    {
        $defaults = self::defaultPayload();
        $row = self::query()->first();
        if (! $row) {
            return $defaults;
        }

        return [
            'profile' => array_merge($defaults['profile'], $row->profile ?? []),
            'tax' => array_merge($defaults['tax'], $row->tax ?? []),
            'billing' => array_merge($defaults['billing'], $row->billing ?? []),
            'notifications' => array_merge($defaults['notifications'], $row->notifications ?? []),
        ];
    }
}
