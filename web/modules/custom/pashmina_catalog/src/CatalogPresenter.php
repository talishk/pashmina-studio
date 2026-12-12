<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog;

use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\ProductInterface;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Drupal\pashmina_catalog\Entity\PieceInterface;
use Drupal\taxonomy\TermInterface;
use CommerceGuys\Intl\Formatter\CurrencyFormatterInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds plain view models for the storefront templates.
 *
 * Templates and components only render what this returns; every lookup that
 * shapes the output adds its cacheability to the metadata object passed in.
 */
final class CatalogPresenter {

  use StringTranslationTrait;

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'commerce_price.currency_formatter')]
    private readonly CurrencyFormatterInterface $currencyFormatter,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
  ) {}

  /**
   * Formats a price the Indian way (₹1,00,000), without paise.
   */
  public function formatPrice(Price $price): string {
    return $this->currencyFormatter->format($price->getNumber(), $price->getCurrencyCode(), [
      'locale' => 'en-IN',
      'maximum_fraction_digits' => 0,
    ]);
  }

  /**
   * View model for a product page.
   *
   * @return array<string, mixed>
   *   Product props for the pashmina:product-detail component.
   */
  public function product(ProductInterface $product, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($product);
    $tier = $this->tier($product, $cache);

    $variation = $product->getDefaultVariation();
    $piece = $variation ? $this->piece($variation, $cache) : NULL;
    if ($variation) {
      $cache->addCacheableDependency($variation);
    }

    return [
      'name' => (string) $product->label(),
      'tier' => $tier ? (string) $tier->label() : '',
      'exchange_eligible' => $tier && $tier->hasField('field_exchange_eligible') && (bool) $tier->get('field_exchange_eligible')->value,
      'available' => $piece?->isAvailable() ?? FALSE,
      'preloved' => $variation && $variation->hasField('field_preloved') && (bool) $variation->get('field_preloved')->value,
      'price' => $variation?->getPrice() ? $this->formatPrice($variation->getPrice()) : '',
      'images' => $piece ? $this->images($piece, 'pashmina_gallery', $cache) : [],
      'piece' => $piece ? $this->pieceSummary($piece, $cache) : NULL,
    ];
  }

  /**
   * View model for a piece's provenance page.
   *
   * @return array<string, mixed>
   *   Props for the pashmina:provenance component.
   */
  public function provenance(PieceInterface $piece, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($piece);
    $documents = [];
    $document_fields = [
      'gi_certificate' => $this->t('GI certificate'),
      'test_report' => $this->t('PTQCC test report'),
    ];
    foreach ($document_fields as $field => $label) {
      $media = $piece->get($field)->entity;
      if ($media instanceof MediaInterface && ($file = $this->sourceFile($media, $cache))) {
        $documents[] = [
          'label' => (string) $label,
          'url' => $this->fileUrlGenerator->generateString($file->getFileUri()),
        ];
      }
    }

    return [
      'name' => (string) $piece->label(),
      'state' => (string) $piece->getState()->getLabel(),
      'images' => $this->images($piece, 'pashmina_gallery', $cache),
      'documents' => $documents,
    ] + $this->pieceSummary($piece, $cache);
  }

  /**
   * Live data for the home page tier cards: cheapest available piece per tier.
   *
   * @return array<string, array<string, string>>
   *   Keyed by tier name: price, url and image_src of the cheapest listing.
   */
  public function tierCards(CacheableMetadata $cache): array {
    // Any product, variation or piece change can move the cheapest listing.
    $cache->addCacheTags([
      'commerce_product_list',
      'commerce_product_variation_list',
      'pashmina_piece_list',
      'taxonomy_term_list:tier',
    ]);

    $product_storage = $this->entityTypeManager->getStorage('commerce_product');
    $ids = $product_storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'pashmina')
      ->condition('status', 1)
      ->execute();

    $cheapest = [];
    foreach ($product_storage->loadMultiple($ids) as $product) {
      assert($product instanceof ProductInterface);
      $tier = $this->tier($product, $cache);
      if (!$tier) {
        continue;
      }
      foreach ($product->getVariations() as $variation) {
        $piece = $this->piece($variation, $cache);
        $price = $variation->getPrice();
        if (!$variation->isPublished() || !$piece?->isAvailable() || !$price) {
          continue;
        }
        $key = (string) $tier->label();
        if (!isset($cheapest[$key]) || $price->lessThan($cheapest[$key]['price'])) {
          $cheapest[$key] = ['price' => $price, 'product' => $product, 'piece' => $piece];
        }
      }
    }

    $cards = [];
    foreach ($cheapest as $tier_name => $match) {
      $images = $this->images($match['piece'], 'pashmina_card', $cache);
      $cards[$tier_name] = [
        'price' => $this->formatPrice($match['price']),
        'url' => $match['product']->toUrl()->toString(),
        'image_src' => $images[0]['src'] ?? '',
        'image_alt' => $images[0]['alt'] ?? '',
      ];
    }
    return $cards;
  }

  /**
   * Artisan and provenance link shared by product and provenance pages.
   *
   * @return array<string, mixed>
   *   Code, provenance URL (when public) and artisan details.
   */
  private function pieceSummary(PieceInterface $piece, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($piece);
    $artisan = $piece->get('artisan')->entity;
    $artisan_data = NULL;
    if ($artisan instanceof NodeInterface && $artisan->isPublished()) {
      $cache->addCacheableDependency($artisan);
      $artisan_data = [
        'name' => (string) $artisan->label(),
        'url' => $artisan->toUrl()->toString(),
        'craft' => (string) ($artisan->get('field_craft')->value ?? ''),
        'house' => (string) ($artisan->get('field_artisan_house')->value ?? ''),
        'region' => (string) ($artisan->get('field_region')->value ?? ''),
      ];
    }
    return [
      'code' => $piece->getCode(),
      // The public page (/p/{code}), not the entity's admin canonical route.
      'provenance_url' => $piece->isPublished() ? Url::fromRoute('pashmina_catalog.provenance', ['code' => $piece->getCode()])->toString() : '',
      'artisan' => $artisan_data,
    ];
  }

  /**
   * Image URLs for a piece in the given image style.
   *
   * @return list<array{src: string, alt: string}>
   *   Images in field order.
   */
  private function images(PieceInterface $piece, string $style_id, CacheableMetadata $cache): array {
    $style = $this->entityTypeManager->getStorage('image_style')->load($style_id);
    if ($style) {
      $cache->addCacheableDependency($style);
    }
    $images = [];
    foreach ($piece->get('images')->referencedEntities() as $media) {
      assert($media instanceof MediaInterface);
      $file = $this->sourceFile($media, $cache);
      if (!$file) {
        continue;
      }
      $uri = $file->getFileUri();
      $images[] = [
        'src' => $style ? $this->fileUrlGenerator->transformRelative($style->buildUrl($uri)) : $this->fileUrlGenerator->generateString($uri),
        'alt' => (string) ($media->get('field_media_image')->alt ?? $media->label()),
      ];
    }
    return $images;
  }

  /**
   * The file behind a media item (image or document).
   */
  private function sourceFile(MediaInterface $media, CacheableMetadata $cache): ?FileInterface {
    if (!$media->isPublished()) {
      return NULL;
    }
    $cache->addCacheableDependency($media);
    $field = $media->getSource()->getConfiguration()['source_field'] ?? '';
    $file = $field ? $media->get($field)->entity : NULL;
    if ($file instanceof FileInterface) {
      $cache->addCacheableDependency($file);
      return $file;
    }
    return NULL;
  }

  /**
   * The product's tier term.
   */
  private function tier(ProductInterface $product, CacheableMetadata $cache): ?TermInterface {
    $tier = $product->hasField('field_tier') ? $product->get('field_tier')->entity : NULL;
    if ($tier instanceof TermInterface) {
      $cache->addCacheableDependency($tier);
      return $tier;
    }
    return NULL;
  }

  /**
   * The piece a variation sells.
   */
  private function piece(ProductVariationInterface $variation, CacheableMetadata $cache): ?PieceInterface {
    $piece = $variation->hasField('field_piece') ? $variation->get('field_piece')->entity : NULL;
    if ($piece instanceof PieceInterface) {
      $cache->addCacheableDependency($piece);
      return $piece;
    }
    return NULL;
  }

}
