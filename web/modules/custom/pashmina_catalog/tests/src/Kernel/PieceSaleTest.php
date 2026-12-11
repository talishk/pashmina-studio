<?php

declare(strict_types=1);

namespace Drupal\Tests\pashmina_catalog\Kernel;

use Drupal\commerce\Context;
use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\ProductVariation;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\commerce_product\Entity\ProductVariationType;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\pashmina_catalog\Entity\Piece;
use Drupal\pashmina_catalog\Entity\PieceInterface;
use Drupal\Tests\commerce_order\Kernel\OrderKernelTestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * One-of-a-kind sale rules: availability, placement, provenance access.
 */
#[Group('pashmina_catalog')]
#[CoversClass(\Drupal\pashmina_catalog\PieceAvailabilityChecker::class)]
#[CoversClass(\Drupal\pashmina_catalog\EventSubscriber\OrderPlacedSubscriber::class)]
#[CoversClass(\Drupal\pashmina_catalog\PieceAccessControlHandler::class)]
final class PieceSaleTest extends OrderKernelTestBase {

  /**
   * {@inheritdoc}
   *
   * @var list<string>
   */
  protected static $modules = [
    'file',
    'image',
    'media',
    'node',
    'taxonomy',
    'text',
    'filter',
    'pashmina_catalog',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('pashmina_piece');
    // User 1 bypasses access checks; occupy it so test users are ordinary.
    $this->createUser();

    // Mirrors the site config: a variation type whose variations each sell
    // exactly one piece.
    ProductVariationType::create([
      'id' => 'pashmina',
      'label' => 'Pashmina piece',
      'orderItemType' => 'default',
    ])->save();
    FieldStorageConfig::create([
      'entity_type' => 'commerce_product_variation',
      'field_name' => 'field_piece',
      'type' => 'entity_reference',
      'settings' => ['target_type' => 'pashmina_piece'],
    ])->save();
    FieldConfig::create([
      'entity_type' => 'commerce_product_variation',
      'bundle' => 'pashmina',
      'field_name' => 'field_piece',
      'label' => 'Piece',
    ])->save();
  }

  /**
   * A piece sells once: placing the order closes it to every other buyer.
   */
  public function testPlacingAnOrderSellsThePiece(): void {
    $piece = $this->createPiece('PS-0001');
    $variation = $this->createVariation($piece);

    $item = $this->createOrderItem($variation);
    $this->assertFalse($this->isUnavailable($item), 'An available piece can be bought.');

    $order = Order::create([
      'type' => 'default',
      'store_id' => $this->store->id(),
      'uid' => $this->createUser()->id(),
      'mail' => 'buyer@example.com',
      'state' => 'draft',
      'order_items' => [$item],
    ]);
    $order->save();
    $order->getState()->applyTransitionById('place');
    $order->save();

    $piece = $this->reloadPiece($piece);
    $this->assertSame('sold', $piece->getState()->getId());
    $this->assertFalse($this->reloadVariation($variation)->isPublished(), 'The listing is taken off sale.');

    $second_buyer = $this->createOrderItem($this->reloadVariation($variation));
    $this->assertTrue($this->isUnavailable($second_buyer), 'A sold piece cannot be bought again.');
  }

  /**
   * Only an available, published piece can be bought.
   */
  public function testUnavailablePiecesCannotBeBought(): void {
    $hidden = $this->createPiece('PS-0002', FALSE);
    $this->assertTrue($this->isUnavailable($this->createOrderItem($this->createVariation($hidden))));

    $retired = $this->createPiece('PS-0003');
    $retired->getState()->applyTransitionById('retire');
    $retired->save();
    $this->assertTrue($this->isUnavailable($this->createOrderItem($this->createVariation($retired))));
  }

  /**
   * Provenance codes are unique and URL-safe.
   */
  public function testProvenanceCodeValidation(): void {
    $this->createPiece('PS-0004');
    $duplicate = Piece::create(['label' => 'Duplicate', 'code' => 'PS-0004']);
    $this->assertGreaterThan(0, $duplicate->validate()->count(), 'Duplicate codes are rejected.');

    $unsafe = Piece::create(['label' => 'Unsafe', 'code' => 'PS 0005/x']);
    $this->assertGreaterThan(0, $unsafe->validate()->count(), 'Codes with spaces or slashes are rejected.');
  }

  /**
   * Provenance pages are public once published, hidden otherwise.
   */
  public function testProvenanceAccess(): void {
    $visitor = $this->createUser(['view pashmina pieces']);
    $this->assertTrue($this->createPiece('PS-0006')->access('view', $visitor));
    $this->assertFalse($this->createPiece('PS-0007', FALSE)->access('view', $visitor));

    $admin = $this->createUser(['administer pashmina pieces']);
    $this->assertTrue($this->createPiece('PS-0008', FALSE)->access('view', $admin), 'Admins can preview hidden pieces.');
  }

  /**
   * Creates and saves a piece.
   */
  private function createPiece(string $code, bool $published = TRUE): PieceInterface {
    $piece = Piece::create(['label' => "Piece $code", 'code' => $code, 'status' => $published]);
    $piece->save();
    return $piece;
  }

  /**
   * Creates a published variation selling the given piece.
   */
  private function createVariation(PieceInterface $piece): ProductVariationInterface {
    $variation = ProductVariation::create([
      'type' => 'pashmina',
      'sku' => $piece->getCode(),
      'price' => new Price('100000', 'USD'),
      'field_piece' => $piece->id(),
      'status' => TRUE,
    ]);
    $variation->save();
    return $variation;
  }

  /**
   * Creates an order item for a variation.
   */
  private function createOrderItem(ProductVariationInterface $variation): OrderItemInterface {
    $item = OrderItem::create([
      'type' => 'default',
      'purchased_entity' => $variation,
      'quantity' => 1,
      'unit_price' => $variation->getPrice(),
    ]);
    $item->save();
    return $item;
  }

  /**
   * Returns TRUE when Commerce reports the item as unavailable.
   */
  private function isUnavailable(OrderItemInterface $item): bool {
    $context = new Context($this->createUser(), $this->store);
    return $this->container->get('commerce_order.availability_manager')->check($item, $context)->isUnavailable();
  }

  /**
   * Reloads a piece from storage.
   */
  private function reloadPiece(PieceInterface $piece): PieceInterface {
    $reloaded = $this->container->get('entity_type.manager')->getStorage('pashmina_piece')->loadUnchanged($piece->id());
    assert($reloaded instanceof PieceInterface);
    return $reloaded;
  }

  /**
   * Reloads a variation from storage.
   */
  private function reloadVariation(ProductVariationInterface $variation): ProductVariationInterface {
    $reloaded = $this->container->get('entity_type.manager')->getStorage('commerce_product_variation')->loadUnchanged($variation->id());
    assert($reloaded instanceof ProductVariationInterface);
    return $reloaded;
  }

}
