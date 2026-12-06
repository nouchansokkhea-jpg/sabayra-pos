<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Subscription & Pricing Plans Feature Flag
    |--------------------------------------------------------------------------
    |
    | When FALSE (Current State):
    | - Platform is 100% Free for all Cambodian businesses.
    | - All subscription paywalls and pricing cards are removed from the public UI.
    | - All features (Touch POS, KDS, Multi-branch, Inventory, Table QR) are 100% free.
    |
    | When TRUE:
    | - Restores the full multi-tier subscription plans, pricing cards, and billing.
    */
    'plans_enabled' => filter_var(env('SUBSCRIPTION_PLANS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
];
