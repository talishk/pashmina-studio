<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;
use Drupal\Core\Entity\EntityPublishedInterface;
use Drupal\state_machine\Plugin\Field\FieldType\StateItemInterface;

/**
 * A single physical pashmina piece and its provenance.
 */
interface PieceInterface extends ContentEntityInterface, EntityChangedInterface, EntityPublishedInterface {

  /**
   * Gets the provenance code (printed on the GI label and encoded in the QR).
   */
  public function getCode(): string;

  /**
   * Gets the lifecycle state item (available, sold, in_exchange, retired).
   */
  public function getState(): StateItemInterface;

  /**
   * Whether the piece can currently be bought.
   */
  public function isAvailable(): bool;

}
