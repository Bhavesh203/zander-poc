<?php

declare(strict_types=1);

namespace ZandersProductLabels\Core\Content\ProductLabel;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class ProductLabelDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'zanders_product_label';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return ProductLabelEntity::class;
    }

    public function getCollectionClass(): string
    {
        return ProductLabelCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField('name', 'name'))->addFlags(new Required()),
            (new StringField('text', 'text'))->addFlags(new Required()),
            new StringField('bg_color', 'bgColor'),
            new StringField('text_color', 'textColor'),
            new StringField('position', 'position'),
            new StringField('shape', 'shape'),
            new IntField('priority', 'priority'),
            new BoolField('active', 'active'),
        ]);
    }
}

