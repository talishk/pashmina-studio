<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog;

use Drupal\commerce\Context;
use Drupal\commerce_order\AvailabilityCheckerInterface;
use Drupal\commerce_order\AvailabilityResult;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\pashmina_catalog\Entity\PieceInterface;

/**
 * Each piece is one of a kind: it can only be bought while it is available.
 *
 * Commerce runs this when adding to cart and again before the order is placed,
 * so two customers cannot both check out the same piece.
 */
final class PieceAvailabilityChecker implements AvailabilityCheckerInterface {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function applies(OrderItemInterface $order_item): bool {
    return self::pieceFor($order_item) !== NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function check(OrderItemInterface $order_item, Context $context): AvailabilityResult {
    $piece = self::pieceFor($order_item);
    if ($piece === NULL || $piece->isAvailable()) {
      return AvailabilityResult::neutral();
    }
    return AvailabilityResult::unavailable((string) $this->t('%piece has just been sold.', ['%piece' => $piece->label()]), 'pashmina_piece_unavailable');
  }

  /**
   * Returns the piece behind an order item, if any.
   */
  public static function pieceFor(OrderItemInterface $order_item): ?PieceInterface {
    $variation = $order_item->getPurchasedEntity();
    if (!$variation instanceof ProductVariationInterface || !$variation->hasField('field_piece')) {
      return NULL;
    }
    $piece = $variation->get('field_piece')->entity;
    return $piece instanceof PieceInterface ? $piece : NULL;
  }

}
