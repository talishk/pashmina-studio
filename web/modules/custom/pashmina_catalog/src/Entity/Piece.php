<?php

declare(strict_types=1);

namespace Drupal\pashmina_catalog\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityPublishedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityViewBuilder;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\pashmina_catalog\Form\PieceForm;
use Drupal\pashmina_catalog\PieceAccessControlHandler;
use Drupal\pashmina_catalog\PieceListBuilder;
use Drupal\state_machine\Plugin\Field\FieldType\StateItemInterface;
use Drupal\views\EntityViewsData;

/**
 * A single physical piece.
 *
 * A piece outlives any one sale: when it comes back through the Exchange
 * Program it is relisted (as pre-loved) on a new product variation that
 * references the same piece, so its provenance stays intact.
 */
#[ContentEntityType(
  id: 'pashmina_piece',
  label: new TranslatableMarkup('Piece'),
  label_collection: new TranslatableMarkup('Pieces'),
  label_singular: new TranslatableMarkup('piece'),
  label_plural: new TranslatableMarkup('pieces'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'label',
    'published' => 'status',
  ],
  handlers: [
    'view_builder' => EntityViewBuilder::class,
    'list_builder' => PieceListBuilder::class,
    'access' => PieceAccessControlHandler::class,
    'views_data' => EntityViewsData::class,
    'form' => [
      'default' => PieceForm::class,
      'add' => PieceForm::class,
      'edit' => PieceForm::class,
      'delete' => ContentEntityDeleteForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  links: [
    'collection' => '/admin/commerce/pieces',
    'add-form' => '/admin/commerce/pieces/add',
    'canonical' => '/admin/commerce/pieces/{pashmina_piece}',
    'edit-form' => '/admin/commerce/pieces/{pashmina_piece}/edit',
    'delete-form' => '/admin/commerce/pieces/{pashmina_piece}/delete',
  ],
  admin_permission: 'administer pashmina pieces',
  base_table: 'pashmina_piece',
  label_count: [
    'singular' => '@count piece',
    'plural' => '@count pieces',
  ],
)]
class Piece extends ContentEntityBase implements PieceInterface {

  use EntityChangedTrait;
  use EntityPublishedTrait;

  /**
   * {@inheritdoc}
   */
  public function getCode(): string {
    return (string) $this->get('code')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function getState(): StateItemInterface {
    $item = $this->get('state')->first();
    assert($item instanceof StateItemInterface);
    return $item;
  }

  /**
   * {@inheritdoc}
   */
  public function isAvailable(): bool {
    return $this->isPublished() && $this->getState()->getId() === 'available';
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields += static::publishedBaseFieldDefinitions($entity_type);

    $fields['label'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Name'))
      ->setDescription(new TranslatableMarkup('e.g. “Ivory Kani shawl with paisley border”.'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', ['type' => 'string_textfield', 'weight' => -10])
      ->setDisplayOptions('view', ['label' => 'hidden', 'type' => 'string', 'weight' => -10])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['code'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Provenance code'))
      ->setDescription(new TranslatableMarkup('Printed on the GI label and encoded in the QR code. Letters, digits and hyphens.'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 64)
      ->addConstraint('UniqueField')
      ->addPropertyConstraints('value', ['Regex' => ['pattern' => '/^[A-Za-z0-9\-]+$/']])
      ->setDisplayOptions('form', ['type' => 'string_textfield', 'weight' => -9])
      ->setDisplayOptions('view', ['label' => 'inline', 'type' => 'string', 'weight' => -9])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['state'] = BaseFieldDefinition::create('state')
      ->setLabel(new TranslatableMarkup('Lifecycle'))
      ->setRequired(TRUE)
      ->setSetting('workflow', 'pashmina_piece')
      ->setDisplayOptions('view', ['label' => 'inline', 'type' => 'list_default', 'weight' => -8])
      ->setDisplayConfigurable('view', TRUE);

    $fields['artisan'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Artisan'))
      ->setSetting('target_type', 'node')
      ->setSetting('handler', 'default:node')
      ->setSetting('handler_settings', ['target_bundles' => ['artisan' => 'artisan']])
      ->setDisplayOptions('form', ['type' => 'entity_reference_autocomplete', 'weight' => 0])
      ->setDisplayOptions('view', ['label' => 'inline', 'type' => 'entity_reference_label', 'weight' => 0])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['images'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Images'))
      ->setCardinality(BaseFieldDefinition::CARDINALITY_UNLIMITED)
      ->setSetting('target_type', 'media')
      ->setSetting('handler', 'default:media')
      ->setSetting('handler_settings', ['target_bundles' => ['image' => 'image']])
      ->setDisplayOptions('form', ['type' => 'media_library_widget', 'weight' => 5])
      ->setDisplayOptions('view', ['label' => 'hidden', 'type' => 'entity_reference_entity_view', 'weight' => 5])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['craft_details'] = BaseFieldDefinition::create('text_long')
      ->setLabel(new TranslatableMarkup('Craft details'))
      ->setDescription(new TranslatableMarkup('Weave, embroidery, dimensions, hours of work.'))
      ->setDisplayOptions('form', ['type' => 'text_textarea', 'weight' => 10])
      ->setDisplayOptions('view', ['label' => 'hidden', 'type' => 'text_default', 'weight' => 10])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['gi_certificate'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('GI certificate'))
      ->setSetting('target_type', 'media')
      ->setSetting('handler', 'default:media')
      ->setSetting('handler_settings', ['target_bundles' => ['document' => 'document']])
      ->setDisplayOptions('form', ['type' => 'media_library_widget', 'weight' => 15])
      ->setDisplayOptions('view', ['label' => 'above', 'type' => 'entity_reference_entity_view', 'weight' => 15])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['test_report'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('PTQCC test report'))
      ->setDescription(new TranslatableMarkup('Pashmina Testing and Quality Certification Centre, Srinagar.'))
      ->setSetting('target_type', 'media')
      ->setSetting('handler', 'default:media')
      ->setSetting('handler_settings', ['target_bundles' => ['document' => 'document']])
      ->setDisplayOptions('form', ['type' => 'media_library_widget', 'weight' => 16])
      ->setDisplayOptions('view', ['label' => 'above', 'type' => 'entity_reference_entity_view', 'weight' => 16])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Hidden until certificates are attached: a public provenance page is a
    // claim, so it is published deliberately.
    $fields['status'] = BaseFieldDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Provenance page published'))
      ->setDefaultValue(FALSE)
      ->setDisplayOptions('form', ['type' => 'boolean_checkbox', 'weight' => 20])
      ->setDisplayConfigurable('form', TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'));

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('Changed'));

    return $fields;
  }

}
