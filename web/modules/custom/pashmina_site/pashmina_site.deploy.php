<?php

/**
 * @file
 * Deploy hooks: content the site needs that cannot travel as config.
 *
 * Run by `drush deploy` after config import. Each hook is idempotent.
 */

declare(strict_types=1);

use Drupal\commerce_store\Entity\StoreInterface;

/**
 * Create the store and the collection tiers.
 */
function pashmina_site_deploy_0001_store_and_tiers(): string {
  $etm = \Drupal::entityTypeManager();
  $messages = [];

  $store_storage = $etm->getStorage('commerce_store');
  $stores = $store_storage->loadByProperties(['name' => 'The Pashmina Studio']);
  $store = reset($stores);
  if ($store instanceof StoreInterface) {
    if (!$store->isDefault()) {
      $store->setDefault(TRUE)->save();
      $messages[] = 'Marked existing store as default.';
    }
  }
  else {
    $store = $store_storage->create([
      'type' => 'online',
      'uid' => 1,
      'name' => 'The Pashmina Studio',
      'mail' => \Drupal::config('system.site')->get('mail'),
      'default_currency' => 'INR',
      // Indian retail prices are quoted GST-inclusive.
      'prices_include_tax' => TRUE,
      // @todo Registered business address before launch.
      'address' => [
        'country_code' => 'IN',
        'locality' => 'Srinagar',
      ],
      'billing_countries' => [],
      'is_default' => TRUE,
    ]);
    $store->save();
    $messages[] = 'Created default store.';
  }

  $term_storage = $etm->getStorage('taxonomy_term');
  // Exchange eligibility per the Phase 1 copy: only Signature (GI-tagged
  // shawls) is stated as eligible. @todo Confirm Heirloom with the business.
  $tiers = [
    'Entry' => FALSE,
    'Signature' => TRUE,
    'Heirloom' => FALSE,
  ];
  $weight = 0;
  foreach ($tiers as $name => $eligible) {
    if (!$term_storage->loadByProperties(['vid' => 'tier', 'name' => $name])) {
      $term_storage->create([
        'vid' => 'tier',
        'name' => $name,
        'weight' => $weight,
        'field_exchange_eligible' => $eligible,
      ])->save();
      $messages[] = "Created tier $name.";
    }
    $weight++;
  }

  return $messages ? implode(' ', $messages) : 'Store and tiers already present.';
}
