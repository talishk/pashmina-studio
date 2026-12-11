<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Element;

/**
 * Hook implementations for pashmina_catalog.
 */
final class PashminaCatalogHooks {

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
   * Prepares variables for the pashmina_piece template.
   *
   * @param array<string, mixed> $variables
   *   Template variables.
   */
  public function preprocessPiece(array &$variables): void {
    $variables['view_mode'] = $variables['elements']['#view_mode'];
    $variables['piece'] = $variables['elements']['#pashmina_piece'];
    $variables['content'] = [];
    foreach (Element::children($variables['elements']) as $key) {
      $variables['content'][$key] = $variables['elements'][$key];
    }
  }

}
