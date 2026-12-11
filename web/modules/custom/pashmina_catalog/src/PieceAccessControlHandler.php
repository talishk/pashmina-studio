<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\pashmina_catalog\Entity\PieceInterface;

/**
 * Access for pieces: provenance pages are public once published.
 */
final class PieceAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResultInterface {
    assert($entity instanceof PieceInterface);
    if ($operation === 'view') {
      return AccessResult::allowedIf($entity->isPublished())
        ->andIf(AccessResult::allowedIfHasPermission($account, 'view pashmina pieces'))
        ->addCacheableDependency($entity)
        ->orIf(AccessResult::allowedIfHasPermission($account, 'administer pashmina pieces'));
    }
    return parent::checkAccess($entity, $operation, $account);
  }

}
