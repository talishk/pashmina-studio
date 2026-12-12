<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog\Hook;

use Drupal\commerce_product\Entity\ProductInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Element;
use Drupal\pashmina_catalog\CatalogPresenter;
use Drupal\pashmina_catalog\Entity\PieceInterface;

/**
 * Hook implementations for pashmina_catalog.
 */
final class PashminaCatalogHooks {

  public function __construct(
    private readonly CatalogPresenter $presenter,
  ) {}

  /**
   * Implements hook_theme().
   *
   * @return array<string, array<string, string>>
   *   Theme hooks.
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'pashmina_piece' => [
        'render element' => 'elements',
        'initial preprocess' => static::class . ':preprocessPiece',
      ],
    ];
  }

  /**
   * Implements hook_theme_suggestions_HOOK() for pashmina_piece.
   *
   * @param array<mixed> $variables
   *   Template variables.
   *
   * @return list<string>
   *   Suggestions, e.g. pashmina_piece__full.
   */
  #[Hook('theme_suggestions_pashmina_piece')]
  public function themeSuggestionsPiece(array $variables): array {
    $view_mode = strtr((string) ($variables['elements']['#view_mode'] ?? 'default'), '.', '_');
    return ['pashmina_piece__' . $view_mode];
  }

  /**
   * Prepares variables for the pashmina_piece template.
   *
   * @param array<mixed> $variables
   *   Template variables.
   */
  public function preprocessPiece(array &$variables): void {
    $variables['view_mode'] = $variables['elements']['#view_mode'];
    $variables['piece'] = $variables['elements']['#pashmina_piece'];
    $variables['content'] = [];
    foreach (Element::children($variables['elements']) as $key) {
      $variables['content'][$key] = $variables['elements'][$key];
    }

    $piece = $variables['piece'];
    if ($piece instanceof PieceInterface && $variables['view_mode'] === 'full') {
      $cache = new CacheableMetadata();
      $variables['provenance'] = $this->presenter->provenance($piece, $cache);
      $cache->applyTo($variables);
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for commerce_product.
   *
   * Hands the product page its view model; the theme renders it.
   *
   * @param array<mixed> $variables
   *   Template variables.
   */
  #[Hook('preprocess_commerce_product')]
  public function preprocessCommerceProduct(array &$variables): void {
    $product = $variables['elements']['#commerce_product'] ?? NULL;
    if (!$product instanceof ProductInterface || $product->bundle() !== 'pashmina' || ($variables['elements']['#view_mode'] ?? '') !== 'full') {
      return;
    }
    $cache = new CacheableMetadata();
    $variables['pashmina_product'] = $this->presenter->product($product, $cache);
    $cache->applyTo($variables);
  }

}
