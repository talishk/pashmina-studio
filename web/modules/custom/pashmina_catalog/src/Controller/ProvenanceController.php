<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\pashmina_catalog\Entity\PieceInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Public provenance page for a piece, reached from its QR code.
 */
final class ProvenanceController extends ControllerBase {

  /**
   * Renders the provenance page.
   *
   * @return array<string, mixed>
   *   A render array.
   */
  public function __invoke(string $code): array {
    $piece = $this->loadViewable($code);
    return $this->entityTypeManager()->getViewBuilder('pashmina_piece')->view($piece, 'full');
  }

  /**
   * Title callback.
   */
  public function title(string $code): string {
    return (string) $this->loadViewable($code)->label();
  }

  /**
   * Loads a piece by code, 404 when missing or not viewable.
   *
   * Unpublished pieces answer 404 rather than 403 so codes can't be probed.
   */
  private function loadViewable(string $code): PieceInterface {
    $pieces = $this->entityTypeManager()->getStorage('pashmina_piece')->loadByProperties(['code' => $code]);
    $piece = reset($pieces);
    if (!$piece instanceof PieceInterface || !$piece->access('view')) {
      throw new NotFoundHttpException();
    }
    return $piece;
  }

}
