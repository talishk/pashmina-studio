<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog\EventSubscriber;

use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\pashmina_catalog\PieceAvailabilityChecker;
use Drupal\state_machine\Event\WorkflowTransitionEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * On order placement: mark pieces sold, take their listings off sale.
 */
final class OrderPlacedSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return ['commerce_order.place.post_transition' => 'onPlace'];
  }

  /**
   * Applies the "sell" transition to every piece in the order.
   */
  public function onPlace(WorkflowTransitionEvent $event): void {
    $order = $event->getEntity();
    assert($order instanceof OrderInterface);
    foreach ($order->getItems() as $order_item) {
      $piece = PieceAvailabilityChecker::pieceFor($order_item);
      if ($piece === NULL) {
        continue;
      }
      $state = $piece->getState();
      if ($state->isTransitionAllowed('sell')) {
        $state->applyTransitionById('sell');
        $piece->save();
      }
      $variation = $order_item->getPurchasedEntity();
      if ($variation instanceof ProductVariationInterface && $variation->isPublished()) {
        $variation->setUnpublished()->save();
      }
    }
  }

}
