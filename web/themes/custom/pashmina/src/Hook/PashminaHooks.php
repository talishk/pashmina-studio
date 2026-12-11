<?php

declare(strict_types=1);

namespace Drupal\pashmina\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Hook implementations for pashmina.
 */
class PashminaHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    #[Autowire(service: 'extension.list.theme')]
    private readonly ThemeExtensionList $themeList,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
  ) {}

  /**
   * Implements hook_preprocess_page().
   *
   * Supplies the presentational data the header/footer components need.
   *
   * @param array<mixed> $variables
   *   Template variables.
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    $site = $this->configFactory->get('system.site');
    $theme_path = $this->themeList->getPath('pashmina');

    $variables['site_name'] = $site->get('name');
    $variables['pashmina'] = [
      'logo_small' => $this->fileUrlGenerator->generateString($theme_path . '/images/logo-256.jpg'),
      // Home-page section anchors. Interim until a main menu exists.
      'nav_links' => [
        ['label' => (string) $this->t('Collections'), 'anchor' => 'collection'],
        ['label' => (string) $this->t('Heritage'), 'anchor' => 'heritage'],
        ['label' => (string) $this->t('Exchange'), 'anchor' => 'exchange'],
        ['label' => (string) $this->t('GI Certified'), 'anchor' => 'gi'],
      ],
      // @todo Real profile URLs.
      'social' => [
        ['label' => (string) $this->t('Instagram'), 'url' => '#'],
        ['label' => (string) $this->t('WhatsApp'), 'url' => '#'],
        ['label' => (string) $this->t('Email'), 'url' => '#'],
      ],
    ];

    CacheableMetadata::createFromRenderArray($variables)
      ->addCacheableDependency($site)
      ->applyTo($variables);
  }

  /**
   * Implements hook_preprocess_image_widget().
   *
   * @param array<string, mixed> $variables
   *   Template variables.
   */
  #[Hook('preprocess_image_widget')]
  public function preprocessImageWidget(array &$variables): void {
    $data = &$variables['data'];
    // This prevents image widget templates from rendering preview container
    // HTML to users that do not have permission to access these previews.
    // @todo revisit in https://drupal.org/node/953034
    // @todo revisit in https://drupal.org/node/3114318
    if (isset($data['preview']['#access']) && $data['preview']['#access'] === FALSE) {
      unset($data['preview']);
    }
  }

}
