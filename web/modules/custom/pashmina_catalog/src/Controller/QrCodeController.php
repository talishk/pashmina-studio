<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Url;
use Drupal\pashmina_catalog\Entity\PieceInterface;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * Serves a print-ready SVG QR code pointing at a piece's provenance page.
 */
final class QrCodeController {

  /**
   * Returns the QR code as an SVG download.
   */
  public function __invoke(PieceInterface $pashmina_piece): CacheableResponse {
    $url = Url::fromRoute('pashmina_catalog.provenance', ['code' => $pashmina_piece->getCode()], ['absolute' => TRUE])->toString(TRUE);

    // High error correction: labels get handled, folded and stitched.
    $qr = new QrCode(data: $url->getGeneratedUrl(), errorCorrectionLevel: ErrorCorrectionLevel::High, size: 600, margin: 24);
    $svg = (new SvgWriter())->write($qr)->getString();

    $response = new CacheableResponse($svg, 200, [
      'Content-Type' => 'image/svg+xml',
      'Content-Disposition' => 'inline; filename="' . $pashmina_piece->getCode() . '.svg"',
    ]);
    $response->addCacheableDependency(CacheableMetadata::createFromObject($pashmina_piece)->merge(CacheableMetadata::createFromObject($url)));
    return $response;
  }

}
