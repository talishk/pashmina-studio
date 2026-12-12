<?php

declare(strict_types=1);

namespace Drupal\pashmina_site\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\pashmina_catalog\CatalogPresenter;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Builds the home page from the pashmina theme's single-directory components.
 *
 * Interim: copy lives here as translatable strings until the home page gets an
 * editable content model. Collection cards keep their tier copy but take
 * price, link and image from the cheapest available piece in each tier.
 */
final class HomeController extends ControllerBase {

  public function __construct(
    private readonly ThemeExtensionList $themeList,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
    private readonly CatalogPresenter $presenter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('extension.list.theme'),
      $container->get('file_url_generator'),
      $container->get('pashmina_catalog.presenter'),
    );
  }

  /**
   * Renders the home page.
   *
   * @return array<string, mixed>
   *   A render array.
   */
  public function __invoke(): array {
    $logo = $this->themeAsset('images/logo.jpg');
    $logo_small = $this->themeAsset('images/logo-256.jpg');
    $cache = new CacheableMetadata();
    $live_cards = $this->presenter->tierCards($cache);

    $build = [
      'hero' => $this->component('hero', [
        'eyebrow' => $this->t('Kashmir ✦ Government GI Certified'),
        'title_line1' => $this->t('The Pashmina'),
        'title_line2' => $this->t('Studio'),
        'tagline' => $this->t('Crafted by 200 Year Old Artisan Houses'),
        'description' => $this->t('GI-certified pure Kashmiri pashmina with provenance you can verify.'),
        'primary_cta' => ['label' => $this->t('Explore Collection'), 'url' => '#collection'],
        'secondary_cta' => ['label' => $this->t('Our Story'), 'url' => '#heritage'],
        'emblem_src' => $logo,
        'emblem_alt' => $this->t('The Pashmina Studio emblem: a Kashmiri artisan weaving at a handloom, crafted by 200 year old artisan houses'),
        'ring_text' => $this->t('GI Certified ✦ Pure Changthangi ✦ Handwoven in Kashmir ✦'),
        'caption' => $this->t('Government GI Certified'),
      ]),
      'marquee' => $this->component('marquee', [
        'items' => [
          $this->t('GI Certified'),
          $this->t('Pure Changthangi Fiber'),
          $this->t('Handwoven in Kashmir'),
          $this->t('200 Year Heritage'),
          $this->t('Exchange Program'),
          $this->t('Worldwide Delivery'),
        ],
      ]),
      'heritage' => $this->component('heritage', [
        'eyebrow' => $this->t('Heritage'),
        'big_number' => 200,
        'big_label' => $this->t('Years of Artisan Heritage'),
        'lede' => $this->t('Pure Changthangi fiber, artisan traceability, and India’s first'),
        'lede_em' => $this->t('Exchange Program.'),
        'link' => ['label' => $this->t('Discover the collection'), 'url' => '#collection'],
        'stats' => [
          ['value' => '100%', 'target' => 100, 'suffix' => '%', 'label' => $this->t('Pure Changthangi Fiber')],
          ['value' => '70%', 'target' => 70, 'suffix' => '%', 'label' => $this->t('Exchange Credit Value')],
          ['value' => 'GI', 'label' => $this->t('Government GI Certified')],
        ],
      ]),
      'collection' => $this->component('collection', [
        'eyebrow' => $this->t('The Collection'),
        'title' => $this->t('Three Tiers of'),
        'title_em' => $this->t('Luxury'),
        'intro' => $this->t('From a first stole to an heirloom worked by hand over months — each piece GI-verified.'),
        'hint' => $this->t('Scroll to explore'),
        'cards' => $this->withLiveData($live_cards, [
          [
            'tier_key' => 'Entry',
            'index' => 'I',
            'tier' => $this->t('Entry'),
            'name' => $this->t('Pure Pashmina Stoles'),
            'description' => $this->t('Your first step into authentic pashmina. Lightweight, versatile, and perfect for every season.'),
            'price' => '₹30,000',
            'price_note' => $this->t('onwards'),
            'placeholder' => 'stole',
            'placeholder_label' => $this->t('Stole photo'),
          ],
          [
            'tier_key' => 'Signature',
            'index' => 'II',
            'tier' => $this->t('Signature'),
            'name' => $this->t('GI-Tagged Shawls'),
            'description' => $this->t('Pure pashmina with full GI certification, artisan traceability, and Exchange Program eligibility.'),
            'price' => '₹1,00,000',
            'price_note' => $this->t('onwards'),
            'badge' => $this->t('Most Popular'),
            'arch' => TRUE,
            'featured' => TRUE,
            'placeholder' => 'shawl',
            'placeholder_label' => $this->t('Shawl photo'),
          ],
          [
            'tier_key' => 'Heirloom',
            'index' => 'III',
            'tier' => $this->t('Heirloom'),
            'name' => $this->t('Sozni & Jamavar'),
            'description' => $this->t('Hand-embroidered masterpieces. Months of work per piece. Museum-grade craftsmanship.'),
            'price' => '₹2,00,000',
            'price_note' => $this->t('onwards'),
            'placeholder' => 'heirloom',
            'placeholder_label' => $this->t('Embroidered photo'),
          ],
        ]),
        'end_text' => $this->t('Every piece arrives with its GI label and a QR code you can verify.'),
        'end_cta' => ['label' => $this->t('Verify Provenance'), 'url' => '#gi'],
      ]),
      'exchange' => $this->component('exchange', [
        'eyebrow' => $this->t('First of its kind'),
        'title' => $this->t('The Exchange'),
        'title_em' => $this->t('Program'),
        'figure' => '70',
        'description' => $this->t('Wear your pashmina for 6 months. Return it in good condition and receive 70% of your purchase value as store credit. A rotating luxury wardrobe.'),
        'cta' => ['label' => $this->t('Learn More'), 'url' => '#exchange'],
        'steps' => [
          [
            'title' => $this->t('Purchase your pashmina'),
            'text' => $this->t('Choose from our GI-certified collection'),
          ],
          ['title' => $this->t('Wear and cherish it'), 'text' => $this->t('Enjoy your piece for up to 6 months')],
          ['title' => $this->t('Return in good condition'), 'text' => $this->t('We inspect and approve the return')],
          [
            'title' => $this->t('Receive 70% store credit'),
            'text' => $this->t('Redeem on your next piece within 12 months'),
          ],
        ],
      ]),
      'trust' => $this->component('trust-grid', [
        'eyebrow' => $this->t('Authenticity Guaranteed'),
        'title' => $this->t('GI-Certified'),
        'title_em' => $this->t('Provenance'),
        'description' => $this->t('Every piece tested and certified by the Pashmina Testing and Quality Certification Centre, Srinagar. Government-issued GI label, craft council certificate, and verifiable QR code.'),
        'items' => [
          [
            'icon' => 'gi',
            'title' => $this->t('GI Tag Verified'),
            'lines' => [$this->t('Government GI certified'), $this->t('Kashmir Pashmina')],
          ],
          [
            'icon' => 'qr',
            'title' => $this->t('QR Traceability'),
            'lines' => [$this->t('Scan to verify origin,'), $this->t('artisan and certification')],
          ],
          [
            'icon' => 'fiber',
            'title' => $this->t('Pure Fiber'),
            'lines' => [$this->t('100% Changthangi goat'), $this->t('pashmina, no blends')],
          ],
          [
            'icon' => 'artisan',
            'title' => $this->t('Artisan Identity'),
            'lines' => [$this->t('Know the craftsperson'), $this->t('behind your piece')],
          ],
        ],
      ]),
      'signup' => $this->component('signup', [
        'seal_src' => $logo_small,
        'title' => $this->t('Begin Your Pashmina'),
        'title_em' => $this->t('Journey'),
        'text' => $this->t('Early access to new pieces, artisan stories, and exclusive exchange offers.'),
        'placeholder' => $this->t('Your email address'),
        'button_label' => $this->t('Join'),
        'success' => $this->t('Thank you — you’re on the list. Welcome to the Studio.'),
      ]),
      '#attached' => [
        'html_head' => [
          [
            [
              '#tag' => 'meta',
              '#attributes' => [
                'name' => 'description',
                'content' => $this->t("Authentic GI-certified Kashmiri pashmina from 200-year-old artisan houses. Pure Changthangi fiber, artisan traceability, and India's first Exchange Program."),
              ],
            ],
            'pashmina_description',
          ],
        ],
      ],
    ];
    $cache->applyTo($build);
    return $build;
  }

  /**
   * Overlays live price, link and image onto the static tier cards.
   *
   * @param array<string, array<string, string>> $live
   *   Live data keyed by tier name, from CatalogPresenter::tierCards().
   * @param list<array<string, mixed>> $cards
   *   Static tier cards; each carries a 'tier_key' matching a tier name.
   *
   * @return list<array<string, mixed>>
   *   Cards ready for the collection component.
   */
  private function withLiveData(array $live, array $cards): array {
    foreach ($cards as &$card) {
      $card = ($live[$card['tier_key']] ?? []) + $card;
      unset($card['tier_key']);
    }
    return $cards;
  }

  /**
   * Builds an SDC render element from the pashmina theme.
   *
   * Props are cast to plain strings: SDC validates against JSON schema, and
   * translatable markup objects are not strings to the validator.
   *
   * @param string $name
   *   Component machine name.
   * @param array<string, mixed> $props
   *   Component props.
   *
   * @return array<string, mixed>
   *   A component render element.
   */
  private function component(string $name, array $props): array {
    return [
      '#type' => 'component',
      '#component' => 'pashmina:' . $name,
      '#props' => $this->stringify($props),
    ];
  }

  /**
   * Recursively casts Stringable values (e.g. TranslatableMarkup) to strings.
   *
   * @param array<mixed> $values
   *   Values to cast.
   *
   * @return array<mixed>
   *   The cast values.
   */
  private function stringify(array $values): array {
    foreach ($values as $key => $value) {
      if (is_array($value)) {
        $values[$key] = $this->stringify($value);
      }
      elseif ($value instanceof \Stringable) {
        $values[$key] = (string) $value;
      }
    }
    return $values;
  }

  /**
   * Returns the public URL of an asset shipped in the pashmina theme.
   */
  private function themeAsset(string $path): string {
    return $this->fileUrlGenerator->generateString($this->themeList->getPath('pashmina') . '/' . $path);
  }

}
