<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Url;
use Drupal\pashmina_catalog\Entity\PieceInterface;

/**
 * Admin list of pieces.
 */
final class PieceListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   *
   * @return array<string, mixed>
   *   Header cells.
   */
  public function buildHeader(): array {
    return [
      'label' => $this->t('Name'),
      'code' => $this->t('Code'),
      'state' => $this->t('Lifecycle'),
      'published' => $this->t('Provenance page'),
    ] + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   *
   * @return array<string, mixed>
   *   Row cells.
   */
  public function buildRow(EntityInterface $entity): array {
    assert($entity instanceof PieceInterface);
    return [
      'label' => $entity->toLink(),
      'code' => $entity->getCode(),
      'state' => $entity->getState()->getLabel(),
      'published' => $entity->isPublished() ? $this->t('Published') : $this->t('Hidden'),
    ] + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   *
   * @return array<string, mixed>
   *   Operations.
   */
  protected function getDefaultOperations(EntityInterface $entity, ?CacheableMetadata $cacheability = NULL): array {
    assert($entity instanceof PieceInterface);
    $operations = parent::getDefaultOperations($entity, $cacheability);
    $operations['provenance'] = [
      'title' => $this->t('Provenance page'),
      'weight' => 20,
      'url' => Url::fromRoute('pashmina_catalog.provenance', ['code' => $entity->getCode()]),
    ];
    $operations['qr'] = [
      'title' => $this->t('QR code (SVG)'),
      'weight' => 21,
      'url' => Url::fromRoute('pashmina_catalog.piece_qr', ['pashmina_piece' => $entity->id()]),
    ];
    return $operations;
  }

}
